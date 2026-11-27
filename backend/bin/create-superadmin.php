<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Database\Connection;
use PDO;

$email = strtolower(trim(getenv('SUPERADMIN_EMAIL') ?: ($argv[1] ?? '')));
$password = getenv('SUPERADMIN_PASSWORD') ?: '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Define SUPERADMIN_EMAIL con un correo válido.\n");
    exit(1);
}

$pdo = Connection::create();
$existingUser = $pdo->prepare('SELECT id FROM users WHERE email = :email');
$existingUser->execute(['email' => $email]);
$userId = $existingUser->fetchColumn();

if ($userId === false) {
    if (strlen($password) < 12) {
        fwrite(STDERR, "SUPERADMIN_PASSWORD es obligatoria (mínimo 12 caracteres) al crear la cuenta.\n");
        exit(1);
    }

    $createUser = $pdo->prepare(
        'INSERT INTO users (email, name, password_hash, email_verified_at)
         VALUES (:email, :name, :password_hash, CURRENT_TIMESTAMP)'
    );
    $createUser->execute([
        'email' => $email,
        'name' => 'Superadmin',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $userId = (int) $pdo->lastInsertId();
} elseif ($password !== '') {
    if (strlen($password) < 12) {
        fwrite(STDERR, "SUPERADMIN_PASSWORD debe tener al menos 12 caracteres.\n");
        exit(1);
    }

    $updatePassword = $pdo->prepare(
        'UPDATE users SET password_hash = :password_hash, email_verified_at = COALESCE(email_verified_at, CURRENT_TIMESTAMP), active = 1 WHERE id = :id'
    );
    $updatePassword->execute([
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'id' => $userId,
    ]);
}

$promote = $pdo->prepare('INSERT INTO platform_admins (user_id) VALUES (:user_id) ON DUPLICATE KEY UPDATE user_id = user_id');
$promote->execute(['user_id' => $userId]);

fwrite(STDOUT, "Superadmin configurado para {$email}.\n");
