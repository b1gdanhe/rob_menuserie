<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\ContactMessageRepository;
use App\Support\Flash;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class MessageController
{
    public function __construct(
        private Twig $twig,
        private ContactMessageRepository $messages,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'admin/messages/index.twig', [
            'active' => 'messages',
            'messages' => $this->messages->all(),
        ]);
    }

    public function markProcessed(Request $request, Response $response, array $args): Response
    {
        $this->messages->markProcessed((int) $args['id']);
        Flash::set('success', 'Demande marquée comme traitée.');

        return $response->withHeader('Location', '/admin/messages')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->messages->delete((int) $args['id']);
        Flash::set('success', 'Demande supprimée.');

        return $response->withHeader('Location', '/admin/messages')->withStatus(302);
    }
}
