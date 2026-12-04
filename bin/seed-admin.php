<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Database;
use App\Env;
use App\Models\UserRepository;
use App\Security\Password;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$email = trim(Env::get('ADMIN_EMAIL', ''));
$password = Env::get('ADMIN_PASSWORD', '');
$name = trim(Env::get('ADMIN_NAME', 'Administrateur'));

if ($email === '' || $password === '') {
    fwrite(STDOUT, "ADMIN_EMAIL / ADMIN_PASSWORD not set: admin seeding skipped.\n");
    exit(0);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "ADMIN_PASSWORD must be at least 8 characters.\n");
    exit(1);
}

$repo = new UserRepository(Database::connect());
if ($repo->findByEmail($email) !== null) {
    fwrite(STDOUT, "Admin already exists: nothing to do.\n");
    exit(0);
}

$id = $repo->create($email, $name, 'admin', Password::hash($password));
fwrite(STDOUT, "Admin created (#{$id}).\n");
