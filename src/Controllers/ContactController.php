<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ContactMessageRepository;
use App\Repositories\SettingRepository;
use App\Support\Honeypot;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ContactController
{
    private const RATE_LIMIT_MAX = 5;
    private const RATE_LIMIT_MINUTES = 10;

    public function __construct(
        private ContactMessageRepository $messages,
        private SettingRepository $settings,
    ) {
    }

    public function submit(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $ip = $this->clientIp($request);

        if (Honeypot::isBot($data)) {
            // On répond succès pour ne pas indiquer au bot qu'il a été détecté,
            // mais rien n'est enregistré.
            return $this->json($response, 200, ['ok' => true]);
        }

        if ($this->messages->countRecentByIp($ip, self::RATE_LIMIT_MINUTES) >= self::RATE_LIMIT_MAX) {
            return $this->json($response, 429, [
                'ok' => false,
                'error' => 'Trop de demandes envoyées. Merci de réessayer dans quelques minutes.',
            ]);
        }

        $errors = $this->validate($data);
        if ($errors !== []) {
            return $this->json($response, 422, ['ok' => false, 'errors' => $errors]);
        }

        $this->messages->create([
            'name' => trim((string) $data['name']),
            'phone' => trim((string) $data['phone']),
            'email' => trim((string) $data['email']),
            'service_type' => trim((string) ($data['service_type'] ?? '')),
            'message' => trim((string) $data['message']),
            'ip_address' => $ip,
        ]);

        $whatsappNumber = $this->settings->get('whatsapp_number', $_ENV['CONTACT_WHATSAPP_NUMBER'] ?? '');

        return $this->json($response, 201, [
            'ok' => true,
            'whatsappNumber' => $whatsappNumber,
        ]);
    }

    private function validate(array $data): array
    {
        $errors = [];

        if (trim((string) ($data['name'] ?? '')) === '') {
            $errors['name'] = 'Le nom est requis.';
        }

        $phone = trim((string) ($data['phone'] ?? ''));
        if ($phone === '' || !preg_match('/^[0-9+\s().-]{6,20}$/', $phone)) {
            $errors['phone'] = 'Numéro de téléphone invalide.';
        }

        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail invalide.';
        }

        if (trim((string) ($data['message'] ?? '')) === '') {
            $errors['message'] = 'Le message est requis.';
        }

        return $errors;
    }

    private function clientIp(Request $request): string
    {
        $server = $request->getServerParams();

        return $server['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    private function json(Response $response, int $status, array $payload): Response
    {
        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }
}
