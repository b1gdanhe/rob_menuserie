<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\PortfolioRepository;
use App\Support\Flash;
use App\Support\ImageUploader;
use App\Support\PortfolioCategories;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class PortfolioController
{
    public function __construct(
        private Twig $twig,
        private PortfolioRepository $portfolio,
        private ImageUploader $uploader,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'admin/portfolio/index.twig', [
            'active' => 'portfolio',
            'items' => $this->portfolio->all(),
            'categoryLabels' => PortfolioCategories::LABELS,
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'admin/portfolio/form.twig', [
            'active' => 'portfolio',
            'item' => null,
            'categories' => PortfolioCategories::keys(),
            'categoryLabels' => PortfolioCategories::LABELS,
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $item = $this->portfolio->find((int) $args['id']);
        if ($item === null) {
            return $response->withHeader('Location', '/admin/portfolio')->withStatus(302);
        }

        return $this->twig->render($response, 'admin/portfolio/form.twig', [
            'active' => 'portfolio',
            'item' => $item,
            'categories' => PortfolioCategories::keys(),
            'categoryLabels' => PortfolioCategories::LABELS,
        ]);
    }

    public function store(Request $request, Response $response, array $args): Response
    {
        $id = isset($args['id']) ? (int) $args['id'] : null;
        $data = (array) $request->getParsedBody();
        $existing = $id !== null ? $this->portfolio->find($id) : null;
        $redirectBack = $id ? "/admin/portfolio/{$id}/edit" : '/admin/portfolio/new';

        $title = trim((string) ($data['title'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));

        if ($title === '' || $description === '' || !in_array($category, PortfolioCategories::keys(), true)) {
            Flash::set('error', 'Titre, description et catégorie (valide) sont obligatoires.');

            return $response->withHeader('Location', $redirectBack)->withStatus(302);
        }

        $image = $existing['image'] ?? '';
        $uploadedFiles = $request->getUploadedFiles();
        if (!empty($uploadedFiles['image']) && $uploadedFiles['image']->getError() === UPLOAD_ERR_OK) {
            try {
                $image = $this->uploader->store($uploadedFiles['image']);
            } catch (\RuntimeException $e) {
                Flash::set('error', $e->getMessage());

                return $response->withHeader('Location', $redirectBack)->withStatus(302);
            }
        } elseif ($id === null) {
            Flash::set('error', 'Une image est obligatoire pour une nouvelle réalisation.');

            return $response->withHeader('Location', $redirectBack)->withStatus(302);
        }

        $payload = [
            'category' => $category,
            'title' => $title,
            'description' => $description,
            'image' => $image,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'active' => isset($data['active']) ? 1 : 0,
        ];

        if ($id !== null && $existing !== null) {
            $this->portfolio->update($id, $payload);
            Flash::set('success', 'Réalisation mise à jour.');
        } else {
            $this->portfolio->create($payload);
            Flash::set('success', 'Réalisation ajoutée.');
        }

        return $response->withHeader('Location', '/admin/portfolio')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->portfolio->delete((int) $args['id']);
        Flash::set('success', 'Réalisation supprimée.');

        return $response->withHeader('Location', '/admin/portfolio')->withStatus(302);
    }
}
