<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\TestimonialRepository;
use App\Support\Flash;
use App\Support\ImageUploader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class TestimonialController
{
    public function __construct(
        private Twig $twig,
        private TestimonialRepository $testimonials,
        private ImageUploader $uploader,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'admin/testimonials/index.twig', [
            'active' => 'testimonials',
            'testimonials' => $this->testimonials->all(),
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->twig->render($response, 'admin/testimonials/form.twig', [
            'active' => 'testimonials',
            'testimonial' => null,
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $testimonial = $this->testimonials->find((int) $args['id']);
        if ($testimonial === null) {
            return $response->withHeader('Location', '/admin/testimonials')->withStatus(302);
        }

        return $this->twig->render($response, 'admin/testimonials/form.twig', [
            'active' => 'testimonials',
            'testimonial' => $testimonial,
        ]);
    }

    public function store(Request $request, Response $response, array $args): Response
    {
        $id = isset($args['id']) ? (int) $args['id'] : null;
        $data = (array) $request->getParsedBody();
        $existing = $id !== null ? $this->testimonials->find($id) : null;
        $redirectBack = $id ? "/admin/testimonials/{$id}/edit" : '/admin/testimonials/new';

        $clientName = trim((string) ($data['client_name'] ?? ''));
        $content = trim((string) ($data['content'] ?? ''));

        if ($clientName === '' || $content === '') {
            Flash::set('error', 'Le nom du client et le témoignage sont obligatoires.');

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
        }

        $rating = max(1, min(5, (int) ($data['rating'] ?? 5)));

        $payload = [
            'client_name' => $clientName,
            'client_role' => trim((string) ($data['client_role'] ?? '')),
            'content' => $content,
            'rating' => $rating,
            'image' => $image,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'active' => isset($data['active']) ? 1 : 0,
        ];

        if ($id !== null && $existing !== null) {
            $this->testimonials->update($id, $payload);
            Flash::set('success', 'Témoignage mis à jour.');
        } else {
            $this->testimonials->create($payload);
            Flash::set('success', 'Témoignage ajouté.');
        }

        return $response->withHeader('Location', '/admin/testimonials')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->testimonials->delete((int) $args['id']);
        Flash::set('success', 'Témoignage supprimé.');

        return $response->withHeader('Location', '/admin/testimonials')->withStatus(302);
    }
}
