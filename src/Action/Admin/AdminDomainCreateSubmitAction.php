<?php

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\Domain\Repository\DomainRepository;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminDomainCreateSubmitAction
{
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly DomainRepository $domainRepository,
    ) {}

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $body = (array) $request->getParsedBody();
        $domain = trim((string) ($body['domain'] ?? ''));
        $isActive = isset($body['is_active']) ? 1 : 0;

        // Validate
        if ($domain === '') {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/domains/create',
                'error',
                'Domain URL is required.',
            );
        }

        if (!filter_var($domain, FILTER_VALIDATE_URL)) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/domains/create',
                'error',
                'Please enter a valid URL (e.g. https://short.io).',
            );
        }

        $domain = rtrim($domain, '/');

        if ($this->domainRepository->domainExists($domain)) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/domains/create',
                'error',
                'This domain already exists.',
            );
        }

        $this->domainRepository->insert([
            'domain' => $domain,
            'is_active' => $isActive,
        ]);

        return $this->responder->redirectWithFlash(
            $response,
            '/admin/domains',
            'success',
            'Domain added successfully.',
        );
    }
}
