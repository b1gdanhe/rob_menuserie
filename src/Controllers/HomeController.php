<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\PortfolioRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TestimonialRepository;
use App\Support\PortfolioCategories;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class HomeController
{
    public function __construct(
        private Twig $twig,
        private ServiceRepository $services,
        private PortfolioRepository $portfolio,
        private TestimonialRepository $testimonials,
        private SettingRepository $settings,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $portfolioItems = $this->portfolio->allActive();
        $categories = array_values(array_unique(array_column($portfolioItems, 'category')));

        $testimonials = array_map(static function (array $testimonial): array {
            $testimonial['stars'] = str_repeat('★', max(0, min(5, (int) $testimonial['rating'])));

            return $testimonial;
        }, $this->testimonials->allActive());

        return $this->twig->render($response, 'home.twig', [
            'services' => $this->services->allActive(),
            'portfolioItems' => $portfolioItems,
            'portfolioCategories' => $categories,
            'categoryLabels' => PortfolioCategories::LABELS,
            'testimonials' => $testimonials,
            'settings' => $this->settings->all(),
        ]);
    }
}
