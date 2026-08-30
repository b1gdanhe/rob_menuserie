<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Factory\ResponseFactory;

/**
 * Bloque l'accès au reste du back-office tant qu'un compte marqué
 * must_change_password (nouveau compte, voir AdminUserRepository::create())
 * n'a pas changé son mot de passe.
 */
final class ForcePasswordChangeMiddleware implements MiddlewareInterface
{
    private const ALLOWED_PATHS = ['/admin/change-password', '/admin/logout'];

    public function process(Request $request, RequestHandler $handler): Response
    {
        $path = $request->getUri()->getPath();

        if (!empty($_SESSION['must_change_password']) && !in_array($path, self::ALLOWED_PATHS, true)) {
            $response = (new ResponseFactory())->createResponse(302);

            return $response->withHeader('Location', '/admin/change-password');
        }

        return $handler->handle($request);
    }
}
