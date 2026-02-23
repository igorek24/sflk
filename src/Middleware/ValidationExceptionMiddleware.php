<?php

/**
 * Validation exception middleware.
 *
 * Catches ValidationException globally and returns:
 * - RFC 7807 JSON errors for API routes
 * - Redirects with flash errors for web routes
 */

declare(strict_types=1);

namespace App\Middleware;

use App\Support\ValidationException;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class ValidationExceptionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly SessionInterface $session,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (ValidationException $e) {
            $path = $request->getUri()->getPath();

            // API routes return JSON
            if (str_starts_with($path, '/api/')) {
                return $this->jsonErrorResponse($e);
            }

            // Web routes redirect back with errors in flash
            return $this->webErrorRedirect($request, $e);
        }
    }

    private function jsonErrorResponse(ValidationException $e): ResponseInterface
    {
        $response = new Response();
        $response->getBody()->write(json_encode([
            'error' => true,
            'type' => 'https://shortener.app/errors/validation',
            'title' => 'Validation Error',
            'status' => 422,
            'detail' => $e->getMessage(),
            'errors' => $e->getErrors(),
        ], JSON_THROW_ON_ERROR));

        return $response
            ->withStatus(422)
            ->withHeader('Content-Type', 'application/problem+json');
    }

    private function webErrorRedirect(ServerRequestInterface $request, ValidationException $e): ResponseInterface
    {
        $flash = $this->session->getFlash();
        $flash->set('errors', $e->getErrors());
        $flash->add('error', $e->getMessage());

        // Preserve old input for re-populating forms
        $body = (array) $request->getParsedBody();
        unset($body['password'], $body['password_confirmation'], $body['current_password']);
        $flash->set('old', $body);

        $referer = $request->getHeaderLine('Referer');
        $redirectUrl = !empty($referer) ? $referer : $request->getUri()->getPath();

        $response = new Response();
        return $response
            ->withStatus(302)
            ->withHeader('Location', $redirectUrl);
    }
}
