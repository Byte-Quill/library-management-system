<?php
declare(strict_types=1);

/**
 * One-time bootstrap: create the first administrator account.
 *
 * Run from the project root after database/001_schema.sql and
 * database/002_seed.sql have been imported:
 *
 *   php scripts/create-admin.php
 *
 * Provide values interactively, or non-interactively via the
 * APP_ADMIN_NAME / APP_ADMIN_EMAIL / APP_ADMIN_PASSWORD environment
 * variables. Refuses to run when an administrator already exists.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

/** @return string */
function admin_prompt(string $label): string
{
    fwrite(STDOUT, $label);
    $line = fgets(STDIN);
    return $line === false ? '' : trim($line);
}

function admin_prompt_password(): string
{
    if (PHP_OS_FAMILY !== 'Windows') {
        passthru('stty -echo');
    }
    $password = admin_prompt('Password: ');
    if (PHP_OS_FAMILY !== 'Windows') {
        passthru('stty echo');
        fwrite(STDOUT, "\n");
    }
    return $password;
}

$name = getenv('APP_ADMIN_NAME') ?: admin_prompt('Name: ');
$email = strtolower(trim(getenv('APP_ADMIN_EMAIL') ?: admin_prompt('Email: ')));
$password = getenv('APP_ADMIN_PASSWORD') ?: admin_prompt_password();

if ($name === '' || mb_strlen($name, 'UTF-8') > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "A valid name and email are required.\n");
    exit(1);
}
if (mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 4096) {
    fwrite(STDERR, "Password must contain at least 8 characters.\n");
    exit(1);
}

try {
    $db = database($config);

    $role = $db->prepare("SELECT id FROM roles WHERE name = 'administrator'");
    $role->execute();
    $roleId = $role->fetchColumn();
    if ($roleId === false) {
        fwrite(STDERR, "Administrator role not found. Run scripts/setup-db.sh first.\n");
        exit(1);
    }

    $existingAdmin = $db->prepare(
        "SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.name = 'administrator'"
    );
    $existingAdmin->execute();
    if ((int) $existingAdmin->fetchColumn() > 0) {
        fwrite(STDERR, "An administrator account already exists. Refusing to create another.\n");
        exit(1);
    }

    $existingEmail = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $existingEmail->execute(['email' => $email]);
    if ($existingEmail->fetchColumn() !== false) {
        fwrite(STDERR, "An account with that email already exists.\n");
        exit(1);
    }

    $db->prepare('INSERT INTO users (role_id, name, email, password_hash) VALUES (:role_id, :name, :email, :password_hash)')
        ->execute([
            'role_id' => $roleId,
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
} catch (Throwable $exception) {
    fwrite(STDERR, "Unable to create administrator.\n");
    exit(1);
}

echo "Administrator account created for {$email}.\n";
