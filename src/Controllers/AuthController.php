<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config;
use App\Env;
use App\Http\Request;
use App\Http\Response;
use App\Models\UserRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\Password;
use App\Security\RateLimiter;
use App\Views\View;

final readonly class AuthController
{
    /** Roles a public sign-up may receive. Admin is never self-assignable. */
    private const array SIGNUP_ROLES = ['pending', 'relations', 'teacher', 'direction'];

    private const string GENERIC_ERROR = 'Identifiants incorrects.';

    public function __construct(
        private UserRepository $users,
        private RateLimiter $limiter,
    ) {
    }

    public function showLogin(Request $request): Response
    {
        if (Auth::user() !== null) {
            return Response::redirect('/');
        }
        $html = View::render('auth/login', ['error' => null, 'email' => ''], null);
        return Response::html($html);
    }

    public function login(Request $request): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }

        $ip = $request->ip();
        $email = $request->input('email');
        $password = (string) ($request->post['password'] ?? '');

        if ($this->limiter->isBlocked($ip, 'login', Config::LOGIN_MAX_ATTEMPTS, Config::LOGIN_WINDOW_SECONDS)) {
            $html = View::render('auth/login', [
                'error' => 'Trop de tentatives. Réessayez dans 10 minutes.',
                'email' => $email,
            ], null);
            return Response::html($html, 429);
        }

        $user = $email !== '' ? $this->users->findByEmail($email) : null;
        if ($user === null || !Password::verify($password, $user['password_hash'])) {
            $this->limiter->record($ip, 'login');
            $html = View::render('auth/login', ['error' => self::GENERIC_ERROR, 'email' => $email], null);
            return Response::html($html, 401);
        }

        if (Password::needsRehash($user['password_hash'])) {
            $this->users->updateHash($user['id'], Password::hash($password));
        }

        $this->limiter->clear($ip, 'login');
        Auth::login($user);
        return Response::redirect('/');
    }

    public function logout(Request $request): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }
        Auth::logout();
        return Response::redirect('/login');
    }

    public function showRegister(Request $request): Response
    {
        if (Auth::user() !== null) {
            return Response::redirect('/');
        }
        return Response::html(View::render('auth/register', [
            'errors' => [],
            'values' => ['full_name' => '', 'email' => ''],
        ], null));
    }

    public function register(Request $request): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }

        $ip = $request->ip();
        if ($this->limiter->isBlocked($ip, 'register', Config::LOGIN_MAX_ATTEMPTS, Config::LOGIN_WINDOW_SECONDS)) {
            return Response::html(View::render('auth/register', [
                'errors' => ['global' => 'Trop de tentatives. Réessayez dans 10 minutes.'],
                'values' => ['full_name' => $request->input('full_name'), 'email' => $request->input('email')],
            ], null), 429);
        }

        $values = [
            'full_name' => $request->input('full_name'),
            'email' => $request->input('email'),
        ];
        $password = (string) ($request->post['password'] ?? '');
        $confirm = (string) ($request->post['password_confirm'] ?? '');

        $errors = $this->validateRegister($values, $password, $confirm);
        if ($errors !== []) {
            $this->limiter->record($ip, 'register');
            return Response::html(View::render('auth/register', ['errors' => $errors, 'values' => $values], null), 422);
        }

        $hash = Password::hash($password);
        $role = Env::get('SIGNUP_ROLE', 'relations');
        if (!in_array($role, self::SIGNUP_ROLES, true)) {
            $role = 'pending';
        }
        $id = $this->users->create($values['email'], $values['full_name'], $role, $hash);
        $this->limiter->clear($ip, 'register');
        Auth::login(['id' => $id, 'role' => $role, 'full_name' => $values['full_name']]);
        flash('success', $role === 'pending'
            ? 'Compte créé. Un administrateur doit maintenant vous attribuer un rôle.'
            : 'Compte créé et approuvé.');
        return Response::redirect('/');
    }

    /**
     * @param array{full_name: string, email: string} $values
     * @return array<string, string>
     */
    private function validateRegister(array $values, string $password, string $confirm): array
    {
        $errors = [];
        if ($values['full_name'] === '' || mb_strlen($values['full_name']) > 100) {
            $errors['full_name'] = 'Indiquez votre nom complet.';
        }
        if ($values['email'] === '' || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Indiquez une adresse e-mail valide.';
        } elseif ($this->users->findByEmail($values['email']) !== null) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        return $errors;
    }
}
