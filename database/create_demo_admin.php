<?php

declare(strict_types=1);

use App\Database\Connection;
use App\Support\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/Support/Env.php';
require dirname(__DIR__) . '/app/Database/Connection.php';

try {
    $password = getenv('EBURSARY_DEMO_ADMIN_PASSWORD');
    if (!is_string($password) || $password === '' || strlen($password) > 72) {
        throw new RuntimeException(
            'Set EBURSARY_DEMO_ADMIN_PASSWORD to a non-empty local setup secret before running this command.'
        );
    }

    Env::load(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');
    $database = require dirname(__DIR__) . '/config/database.php';
    $db = Connection::getInstance($database);

    $existing = $db->prepare(
        'SELECT id, username, role
         FROM users
         WHERE username = :username OR email = :email
         LIMIT 1'
    );
    $existing->execute([
        'username' => 'admin',
        'email' => 'admin@ebursary.local',
    ]);
    $account = $existing->fetch(PDO::FETCH_ASSOC);

    if ($account) {
        if (
            $account['username'] !== 'admin' ||
            $account['role'] !== 'system_admin'
        ) {
            throw new RuntimeException(
                'An account conflicts with the reserved demo administrator identity. No account was changed.'
            );
        }

        fwrite(STDOUT, "The demo system administrator already exists; credentials were not changed.\n");
        exit(0);
    }

    $insert = $db->prepare(
        'INSERT INTO users
            (full_name, email, username, password_hash, role, is_active, must_change_password)
         VALUES
            (:full_name, :email, :username, :password_hash, :role, 1, 1)'
    );
    $insert->execute([
        'full_name' => 'EBursary Demonstration System Administrator',
        'email' => 'admin@ebursary.local',
        'username' => 'admin',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'system_admin',
    ]);

    fwrite(STDOUT, "Demo system administrator created. Change the password immediately after sign-in.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Demo administrator setup failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
