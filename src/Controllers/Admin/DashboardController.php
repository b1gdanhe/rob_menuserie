<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\ContactMessageRepository;
use App\Repositories\PortfolioRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\TestimonialRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class DashboardController
{
    public function __construct(
        private Twig $twig,
        private ServiceRepository $services,
        private PortfolioRepository $portfolio,
        private TestimonialRepository $testimonials,
        private ContactMessageRepository $messages,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $messages = $this->messages->all();
        $newMessages = count(array_filter($messages, static fn (array $m) => $m['status'] === 'new'));

        return $this->twig->render($response, 'admin/dashboard.twig', [
            'active' => 'dashboard',
            'stats' => [
                'services' => count($this->services->all()),
                'portfolio' => count($this->portfolio->all()),
                'testimonials' => count($this->testimonials->all()),
                'messages_total' => count($messages),
                'messages_new' => $newMessages,
            ],
        ]);
    }
}
