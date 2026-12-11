<?php
declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class AuthService
{
    public function __construct(private PDO $db, private ?AuditService $audits = null)
    {
    }

    public function register(string $name, string $email, string $password): bool
    {
        $name = trim($name);
        $email = strtolower(trim($email));

        if ($name === '' || mb_strlen($name, 'UTF-8') > 120 || mb_strlen($email, 'UTF-8') > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 4096) {
            throw new InvalidArgumentException('Please provide valid details. Passwords must contain at least 8 characters.');
        }

        $role = $this->db->query("SELECT id FROM roles WHERE name = 'member'")->fetchColumn();
        if (!$role) {
            throw new RuntimeException('Member role is not configured.');
        }

        $existing = $this->db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $existing->execute(['email' => $email]);
        if ($existing->fetchColumn() !== false) {
            throw new InvalidArgumentException('An account with that email already exists.');
        }

        $statement = $this->db->prepare('INSERT INTO users (role_id, name, email, password_hash) VALUES (:role_id, :name, :email, :password_hash)');
        try {
            $created = $statement->execute([
                'role_id' => $role,
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $exception) {
            // Unique-constraint violation from a concurrent registration.
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('An account with that email already exists.');
            }
            throw $exception;
        }
        if ($created) $this->audits?->record(null, 'user_registered', 'user', (int) $this->db->lastInsertId());
        return $created;
    }

    public function attempt(string $email, string $password): ?array
    {
        $statement = $this->db->prepare('SELECT u.id, u.name, u.email, u.password_hash, r.name AS role FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE u.email = :email AND u.status = \'active\' LIMIT 1');
        $statement->execute(['email' => strtolower($email)]);
        $user = $statement->fetch();

        // Always run password_verify (even for unknown emails) to keep the
        // response timing consistent and slow down account enumeration.
        $hash = $user['password_hash'] ?? '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';
        $validPassword = password_verify($password, $hash);
        if (!$user || !$validPassword) {
            $this->audits?->record(null, 'login_failed', 'user', isset($user['id']) ? (int) $user['id'] : null, ['email_hash' => hash('sha256', strtolower(trim($email)))]);
            return null;
        }

        // Transparently upgrade hashes when the algorithm or cost changes.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->db->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id')->execute([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $user['id'],
            ]);
        }

        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $user['id']]);
        unset($user['password_hash']);
        $this->audits?->record((int) $user['id'], 'login_succeeded', 'user', (int) $user['id']);
        return $user;
    }

    public function requestPasswordReset(string $email): void
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $statement = $this->db->prepare("SELECT id FROM users WHERE email = :email AND status = 'active' LIMIT 1");
        $statement->execute(['email' => $email]);
        $userId = $statement->fetchColumn();
        if ($userId === false) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM password_resets WHERE user_id = :user_id')->execute(['user_id' => (int) $userId]);
            $this->db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute(['user_id' => (int) $userId, 'token_hash' => hash('sha256', $token)]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $baseUrl = rtrim(env('APP_URL', ''), '/');
        $link = $baseUrl . '/reset-password?token=' . $token;
        @mail($email, 'Reset your Digital Library password', "Use this link to reset your password (expires in 1 hour):\n{$link}\nIf you did not request this, ignore this email.\n");
        $this->audits?->record((int) $userId, 'password_reset_requested', 'user', (int) $userId);
    }

    public function resetPassword(string $token, string $password): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            throw new InvalidArgumentException('Invalid or expired reset link.');
        }
        if (mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 4096) {
            throw new InvalidArgumentException('Passwords must contain at least 8 characters.');
        }

        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT id, user_id, used_at, (expires_at <= NOW()) AS expired FROM password_resets WHERE token_hash = :token_hash FOR UPDATE');
            $statement->execute(['token_hash' => hash('sha256', $token)]);
            $row = $statement->fetch();
            if (!$row || $row['used_at'] !== null || (int) $row['expired'] === 1) {
                throw new InvalidArgumentException('Invalid or expired reset link.');
            }
            $this->db->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id')
                ->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $row['user_id']]);
            $this->db->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id')->execute(['id' => $row['id']]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
        $this->audits?->record((int) $row['user_id'], 'password_reset_completed', 'user', (int) $row['user_id']);
    }
}
