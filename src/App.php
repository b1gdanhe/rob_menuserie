<?php

declare(strict_types=1);

namespace App;

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\MessageController;
use App\Controllers\Admin\PortfolioController;
use App\Controllers\Admin\ServiceController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\TestimonialController;
use App\Controllers\ContactController;
use App\Controllers\HomeController;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\ForcePasswordChangeMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Repositories\AdminUserRepository;
use App\Repositories\ContactMessageRepository;
use App\Repositories\PortfolioRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TestimonialRepository;
use App\Support\Flash;
use App\Support\ImageUploader;
use Dotenv\Dotenv;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Csrf\Guard;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;

final class App
{
    public static function create(string $basePath): \Slim\App
    {
        $dotenv = Dotenv::createImmutable($basePath);
        $dotenv->safeLoad();

        self::startSession();

        $db = Database::connection();

        // --- Repositories ---
        $serviceRepo = new ServiceRepository($db);
        $portfolioRepo = new PortfolioRepository($db);
        $testimonialRepo = new TestimonialRepository($db);
        $messageRepo = new ContactMessageRepository($db);
        $settingRepo = new SettingRepository($db);
        $userRepo = new AdminUserRepository($db);

        $uploader = new ImageUploader($basePath . '/public/uploads/portfolio');

        // --- Vue Twig ---
        $debug = ($_ENV['APP_DEBUG'] ?? 'false') === 'true';
        $twig = Twig::create($basePath . '/templates', ['cache' => false, 'debug' => $debug]);

        $app = AppFactory::create();
        $app->setBasePath('');

        // --- Routes publiques ---
        $home = new HomeController($twig, $serviceRepo, $portfolioRepo, $testimonialRepo, $settingRepo);
        $app->get('/', [$home, 'index']);

        $contact = new ContactController($messageRepo, $settingRepo);
        $app->post('/contact', [$contact, 'submit']);

        // --- Routes admin : auth ---
        $auth = new AuthController($twig, $userRepo);
        $app->get('/admin/login', [$auth, 'showLogin']);
        $app->post('/admin/login', [$auth, 'login']);
        $app->post('/admin/logout', [$auth, 'logout']);

        // --- Routes admin protégées ---
        $app->group('/admin', function ($group) use (
            $auth,
            $twig,
            $serviceRepo,
            $portfolioRepo,
            $testimonialRepo,
            $messageRepo,
            $settingRepo,
            $uploader
        ) {
            $dashboard = new DashboardController($twig, $serviceRepo, $portfolioRepo, $testimonialRepo, $messageRepo);
            $group->get('', [$dashboard, 'index']);

            $group->get('/change-password', [$auth, 'showChangePassword']);
            $group->post('/change-password', [$auth, 'changePassword']);

            $services = new ServiceController($twig, $serviceRepo, $uploader);
            $group->get('/services', [$services, 'index']);
            $group->get('/services/new', [$services, 'create']);
            $group->post('/services/new', [$services, 'store']);
            $group->get('/services/{id}/edit', [$services, 'edit']);
            $group->post('/services/{id}/edit', [$services, 'store']);
            $group->post('/services/{id}/delete', [$services, 'delete']);

            $portfolio = new PortfolioController($twig, $portfolioRepo, $uploader);
            $group->get('/portfolio', [$portfolio, 'index']);
            $group->get('/portfolio/new', [$portfolio, 'create']);
            $group->post('/portfolio/new', [$portfolio, 'store']);
            $group->get('/portfolio/{id}/edit', [$portfolio, 'edit']);
            $group->post('/portfolio/{id}/edit', [$portfolio, 'store']);
            $group->post('/portfolio/{id}/delete', [$portfolio, 'delete']);

            $testimonials = new TestimonialController($twig, $testimonialRepo, $uploader);
            $group->get('/testimonials', [$testimonials, 'index']);
            $group->get('/testimonials/new', [$testimonials, 'create']);
            $group->post('/testimonials/new', [$testimonials, 'store']);
            $group->get('/testimonials/{id}/edit', [$testimonials, 'edit']);
            $group->post('/testimonials/{id}/edit', [$testimonials, 'store']);
            $group->post('/testimonials/{id}/delete', [$testimonials, 'delete']);

            $messages = new MessageController($twig, $messageRepo);
            $group->get('/messages', [$messages, 'index']);
            $group->post('/messages/{id}/processed', [$messages, 'markProcessed']);
            $group->post('/messages/{id}/delete', [$messages, 'delete']);

            $settings = new SettingsController($twig, $settingRepo);
            $group->get('/settings', [$settings, 'edit']);
            $group->post('/settings', [$settings, 'update']);
        })->add(new ForcePasswordChangeMiddleware())->add(new AdminAuthMiddleware());

        // --- Middlewares (ordre important, voir commentaires) ---

        // Injecte le token CSRF courant comme variable globale Twig, pour tous les <form>.
        $app->add(function (Request $request, $handler) use ($twig) {
            $twig->getEnvironment()->addGlobal('csrf_name', $request->getAttribute('csrf_name'));
            $twig->getEnvironment()->addGlobal('csrf_value', $request->getAttribute('csrf_value'));
            $twig->getEnvironment()->addGlobal('flash', Flash::consume());
            $twig->getEnvironment()->addGlobal('current_admin', $_SESSION['admin_username'] ?? null);

            return $handler->handle($request);
        });

        // Vérifie/génère le token CSRF sur chaque requête (doit s'exécuter après le parsing du body).
        // Storage = null -> Guard utilise $_SESSION (déjà démarrée ci-dessus) pour persister les tokens
        // entre les requêtes ; persistentTokenMode = true pour tolérer plusieurs onglets/formulaires ouverts.
        $guard = new Guard(
            responseFactory: new ResponseFactory(),
            persistentTokenMode: true,
        );
        $guard->setFailureHandler(function (Request $request, $handler) {
            Flash::set('error', 'Session expirée, merci de réessayer.');
            $referer = $request->getHeaderLine('Referer') ?: '/';

            return (new ResponseFactory())->createResponse(302)->withHeader('Location', $referer);
        });
        $app->add($guard);

        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();

        $app->addErrorMiddleware($debug, true, true);

        // Ajouté en dernier : englobe absolument tout, y compris les pages d'erreur.
        $app->add(new SecurityHeadersMiddleware());

        return $app;
    }

    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['SERVER_PORT'] ?? null) === '443'
        );

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}
