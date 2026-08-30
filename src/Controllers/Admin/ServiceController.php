<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\ServiceRepository;
use App\Support\Flash;
use App\Support\ImageUploader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class ServiceController
{
    public function __construct(
        private Twig $twig,
        private ServiceRepository $services,
        private ImageUploader $uploader,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'admin/services/index.twig', [
            'active' => 'services',
            'services' => $this->services->all(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'admin/services/form.twig', [
            'active' => 'services',
            'service' => null,
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $service = $this->services->find((int) $args['id']);
        if ($service === null) {
            return $response->withHeader('Location', '/admin/services')->withStatus(302);
        }

        return $this->twig->render($response, 'admin/services/form.twig', [
            'active' => 'services',
            'service' => $service,
        ]);
    }

    public function store(Request $request, Response $response, array $args): Response
    {
        $id = isset($args['id']) ? (int) $args['id'] : null;
        $data = (array) $request->getParsedBody();
        $existing = $id !== null ? $this->services->find($id) : null;

        $title = trim((string) ($data['title'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));

        if ($title === '' || $description === '') {
            Flash::set('error', 'Le titre et la description sont obligatoires.');

            return $response->withHeader('Location', $id ? "/admin/services/{$id}/edit" : '/admin/services/new')
                ->withStatus(302);
        }

        $image = $existing['image'] ?? '';
        $uploadedFiles = $request->getUploadedFiles();
        if (!empty($uploadedFiles['image']) && $uploadedFiles['image']->getError() === UPLOAD_ERR_OK) {
            try {
                $image = $this->uploader->store($uploadedFiles['image']);
            } catch (\RuntimeException $e) {
                Flash::set('error', $e->getMessage());

                return $response->withHeader('Location', $id ? "/admin/services/{$id}/edit" : '/admin/services/new')
                    ->withStatus(302);
            }
        }

        $payload = [
            'title' => $title,
            'description' => $description,
            'icon' => trim((string) ($data['icon'] ?? '')),
            'image' => $image,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'active' => isset($data['active']) ? 1 : 0,
        ];

        if ($id !== null && $existing !== null) {
            $this->services->update($id, $payload);
            Flash::set('success', 'Service mis à jour.');
        } else {
            $this->services->create($payload);
            Flash::set('success', 'Service créé.');
        }

        return $response->withHeader('Location', '/admin/services')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->services->delete((int) $args['id']);
        Flash::set('success', 'Service supprimé.');

        return $response->withHeader('Location', '/admin/services')->withStatus(302);
    }
}
