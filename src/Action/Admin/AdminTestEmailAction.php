<?php

/**
 * Admin test email action (session-auth).
 *
 * POST /admin/test-email — sends a test email via MailService.
 * Returns JSON for use with fetch() from the settings page.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Responder\JsonResponder;
use App\Support\Mail\MailService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminTestEmailAction
{
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly MailService $mailService,
    ) {}

    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $body = (array) $request->getParsedBody();
        $to = trim((string) ($body['to'] ?? ''));

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return $this->responder->error(
                $response,
                400,
                'Bad Request',
                'A valid "to" email address is required.',
            );
        }

        try {
            $this->mailService->send(
                $to,
                'Test Email from Snip',
                'emails/test.twig',
                ['to' => $to],
            );
        } catch (\Throwable $e) {
            return $this->responder->error(
                $response,
                500,
                'Mail Error',
                'Failed to send test email: ' . $e->getMessage(),
            );
        }

        return $this->responder->json($response, [
            'message' => 'Test email sent to ' . $to,
        ]);
    }
}
