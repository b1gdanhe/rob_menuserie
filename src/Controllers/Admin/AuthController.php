<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\AdminUserRepository;
use App\Support\Flash;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class AuthController
{
    public function __construct(
        private Twig $twig,
        private AdminUserRepository $users,
    ) {
    }

    public function showLogin(Request $request, Response $response): Response
    {
        if (!empty($_SESSION['admin_id'])) {
            return $response->withHeader('Location', '/admin')->withStatus(302);
        }

        return $this->twig->render($response, 'admin/login.twig');
    }

    public function login(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $user = $username !== '' ? $this->users->findByUsername($username) : null;

        if ($user === null) {
            // Ne pas révéler si le compte existe ou non.
            Flash::set('error', 'Identifiants incorrects.');

            return $response->withHeader('Location', '/admin/login')->withStatus(302);
        }

        if ($this->users->isLocked($user)) {
            Flash::set('error', 'Compte temporairement verrouillé après plusieurs échecs. Réessayez plus tard.');

            return $response->withHeader('Location', '/admin/login')->withStatus(302);
        }

        if (!password_verify($password, $user['password_hash'])) {
            $this->users->registerFailedAttempt((int) $user['id'], (int) $user['failed_attempts']);
            Flash::set('error', 'Identifiants incorrects.');

            return $response->withHeader('Location', '/admin/login')->withStatus(302);
        }

        $this->users->resetFailedAttempts((int) $user['id']);

        // Anti session-fixation : nouvel identifiant de session à chaque connexion.
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['must_change_password'] = $this->users->mustChangePassword($user);

        $destination = $_SESSION['must_change_password'] ? '/admin/change-password' : '/admin';

        return $response->withHeader('Location', $destination)->withStatus(302);
    }

    public function logout(Request $request, Response $response): Response
    {
        $_SESSION = [];
        session_destroy();

        return $response->withHeader('Location', '/admin/login')->withStatus(302);
    }

    public function showChangePassword(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'admin/change_password.twig', [
            'active' => 'change-password',
            'forced' => !empty($_SESSION['must_change_password']),
        ]);
    }

    public function changePassword(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $current = (string) ($data['current_password'] ?? '');
        $new = (string) ($data['new_password'] ?? '');
        $confirm = (string) ($data['confirm_password'] ?? '');

        $user = $this->users->find((int) $_SESSION['admin_id']);

        if ($user === null || !password_verify($current, $user['password_hash'])) {
            Flash::set('error', 'Mot de passe actuel incorrect.');

            return $response->withHeader('Location', '/admin/change-password')->withStatus(302);
        }

        if (strlen($new) < 8) {
            Flash::set('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');

            return $response->withHeader('Location', '/admin/change-password')->withStatus(302);
        }

        if ($new !== $confirm) {
            Flash::set('error', 'La confirmation ne correspond pas au nouveau mot de passe.');

            return $response->withHeader('Location', '/admin/change-password')->withStatus(302);
        }

        $this->users->updatePassword((int) $user['id'], $new);
        $_SESSION['must_change_password'] = false;

        Flash::set('success', 'Mot de passe mis à jour.');

        return $response->withHeader('Location', '/admin')->withStatus(302);
    }
}
