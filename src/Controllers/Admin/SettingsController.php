<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\SettingRepository;
use App\Support\Flash;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

final class SettingsController
{
    /** Clés de paramètres gérées par ce formulaire, avec leur valeur par défaut. */
    private const KEYS = [
        'company_name' => 'RobMenuiserie',
        'brand_prefix' => 'Rob',
        'brand_suffix' => 'Menuiserie',
        'tagline' => "MENUISERIE D'EXCELLENCE",
        'since_year' => '1995',
        'phone_1' => '',
        'phone_2' => '',
        'phone_3' => '',
        'email' => '',
        'address' => '',
        'hours_weekdays' => '',
        'hours_saturday' => '',
        'whatsapp_number' => '',
        'social_facebook' => '',
        'social_instagram' => '',
        'social_twitter' => '',
        'stat_years' => '30+',
        'stat_clients' => '2000+',
        'stat_custom_percent' => '100%',
    ];

    public function __construct(
        private Twig $twig,
        private SettingRepository $settings,
    ) {
    }

    public function edit(Request $request, Response $response): Response
    {
        $current = $this->settings->all();
        $values = [];
        foreach (self::KEYS as $key => $default) {
            $values[$key] = $current[$key] ?? $default;
        }

        return $this->twig->render($response, 'admin/settings/edit.twig', [
            'active' => 'settings',
            'settings' => $values,
        ]);
    }

    public function update(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $values = [];

        foreach (array_keys(self::KEYS) as $key) {
            $values[$key] = trim((string) ($data[$key] ?? ''));
        }

        $this->settings->setMany($values);
        Flash::set('success', 'Paramètres mis à jour.');

        return $response->withHeader('Location', '/admin/settings')->withStatus(302);
    }
}
