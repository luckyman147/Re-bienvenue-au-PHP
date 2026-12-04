<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Models\UserRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Views\View;

final readonly class SettingsController
{
    public function __construct(private UserRepository $users)
    {
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $isAdmin = ($user['role'] ?? '') === 'admin';

        return Response::html(View::render('settings/index', [
            'title' => t('Paramètres – Partenaires Schuman', 'Settings – Partenaires Schuman'),
            'activeNav' => 'settings',
            'currentUser' => $user,
            'isAdmin' => $isAdmin,
            'allUsers' => $isAdmin ? $this->users->allUsers() : [],
        ]));
    }

    public function updateRole(Request $request, int $id): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }

        $role = $request->input('role');
        if (!$this->users->updateRole($id, $role)) {
            flash('error', t('Rôle ou utilisateur invalide.', 'Invalid role or user.'));
            return Response::redirect('/settings');
        }

        flash('success', t('Rôle mis à jour.', 'Role updated.'));
        return Response::redirect('/settings');
    }
}
