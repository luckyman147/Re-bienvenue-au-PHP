<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\Database;
use App\Models\UserRepository;
use App\Security\Password;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$options = getopt('', ['email:', 'name:', 'role:']);
$email = trim((string) ($options['email'] ?? ''));
$name = trim((string) ($options['name'] ?? ''));
$role = trim((string) ($options['role'] ?? ''));

$validRoles = ['pending', 'relations', 'teacher', 'direction', 'admin'];
if ($email === '' || $name === '' || !in_array($role, $validRoles, true)) {
    fwrite(STDERR, "Usage: php bin/create-user.php --email=... --name=... --role=pending|relations|teacher|direction|admin\n");
    exit(1);
}

fwrite(STDOUT, 'Mot de passe : ');
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 8) {
    fwrite(STDERR, "Le mot de passe doit contenir au moins 8 caractères.\n");
    exit(1);
}

$repo = new UserRepository(Database::connect());
if ($repo->findByEmail($email) !== null) {
    fwrite(STDERR, "Un utilisateur existe déjà avec cet e-mail.\n");
    exit(1);
}

$id = $repo->create($email, $name, $role, Password::hash($password));
fwrite(STDOUT, "Utilisateur créé (#{$id}).\n");
