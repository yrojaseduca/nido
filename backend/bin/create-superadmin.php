<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Database\Connection;

$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Uso: php bin/create-superadmin.php usuario@dominio.com\n");
    exit(1);
}

$pdo = Connection::create();
$user = $pdo->prepare('SELECT id, email_verified_at FROM users WHERE email = :email');
$user->execute(['email' => strtolower($email)]);
$record = $user->fetch(PDO::FETCH_ASSOC);
if ($record === false || $record['email_verified_at'] === null) {
    fwrite(STDERR, "El usuario debe existir y tener el email verificado.\n");
    exit(1);
}

$statement = $pdo->prepare('INSERT INTO platform_admins (user_id) VALUES (:user_id) ON DUPLICATE KEY UPDATE user_id = user_id');
$statement->execute(['user_id' => $record['id']]);
fwrite(STDOUT, "Usuario {$email} configurado como superadmin (operación idempotente).\n");
