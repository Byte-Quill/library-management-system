<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use InvalidArgumentException;

final class ProfileService
{
    public function __construct(private UserRepository $users, private ?AuditService $audits = null) {}

    public function update(int $id, array $input): array
    {
        $user = $this->users->find($id);
        $name = trim(str_param($input['name'] ?? '')); $email = strtolower(trim(str_param($input['email'] ?? '')));
        if (!$user || $name === '' || mb_strlen($name, 'UTF-8') > 120 || mb_strlen($email, 'UTF-8') > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Please provide a valid name and email.');
        if ($this->users->emailTakenByOther($id, $email)) throw new InvalidArgumentException('That email is already in use by another account.');
        $passwordHash = null; $currentPassword = str_param($input['current_password'] ?? ''); $newPassword = str_param($input['new_password'] ?? '');
        $emailChanged = $email !== strtolower((string) ($user['email'] ?? ''));
        if ($emailChanged && !password_verify($currentPassword, $user['password_hash'])) {
            throw new InvalidArgumentException('Your current password is required to change your email address.');
        }
        if ($newPassword !== '') {
            if (!password_verify($currentPassword, $user['password_hash']) || mb_strlen($newPassword, 'UTF-8') < 8 || mb_strlen($newPassword, 'UTF-8') > 4096) throw new InvalidArgumentException('Current password or new password is invalid.');
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        if (!$this->users->updateProfile($id, $name, $email, $passwordHash)) throw new InvalidArgumentException('Your account could not be updated.');
        $this->audits?->record($id, 'profile_updated', 'user', $id, ['password_changed' => $passwordHash !== null, 'email_changed' => $emailChanged]);
        return ['id' => $id, 'name' => $name, 'email' => $email, 'role' => $user['role'] ?? 'member', 'password_changed' => $passwordHash !== null];
    }
}