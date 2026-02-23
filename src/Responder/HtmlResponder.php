<?php

/**
 * HTML responder.
 *
 * Wraps Twig rendering with common template data injection.
 */

declare(strict_types=1);

namespace App\Responder;

use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Slim\Views\Twig;

final class HtmlResponder
{
    public function __construct(
        private readonly Twig $twig,
        private readonly SessionInterface $session,
    ) {}

    /**
     * Render a Twig template with common data.
     *
     * @param ResponseInterface $response PSR-7 response
     * @param string $template Template path
     * @param array $data Template data
     * @return ResponseInterface
     */
    public function render(ResponseInterface $response, string $template, array $data = []): ResponseInterface
    {
        $flash = $this->session->getFlash();

        // Build flash errors — set() stores the value directly, get() returns it
        $errorData = $flash->get('errors');
        if (!is_array($errorData)) {
            $errorData = [];
        }

        // One-time display values (e.g. newly created API key)
        $newApiKeyData = $flash->get('new_api_key');
        $newApiKey = is_array($newApiKeyData) ? ($newApiKeyData[0] ?? null) : null;

        // Inject flash messages (user and old input handled by TwigGlobalsMiddleware)
        $data = array_merge([
            'flash' => [
                'success' => $flash->get('success') ?: [],
                'error' => $flash->get('error') ?: [],
                'warning' => $flash->get('warning') ?: [],
                'info' => $flash->get('info') ?: [],
                'errors' => $errorData,
                'new_api_key' => $newApiKey ?: null,
            ],
        ], $data);

        return $this->twig->render($response, $template, $data);
    }

    /**
     * Redirect to a URL.
     *
     * @param ResponseInterface $response PSR-7 response
     * @param string $url Redirect URL
     * @param int $status HTTP status code (302 or 301)
     * @return ResponseInterface
     */
    public function redirect(ResponseInterface $response, string $url, int $status = 302): ResponseInterface
    {
        return $response
            ->withStatus($status)
            ->withHeader('Location', $url);
    }

    /**
     * Redirect back with a flash message.
     *
     * @param ResponseInterface $response PSR-7 response
     * @param string $url Redirect URL
     * @param string $type Flash message type (success, error, warning, info)
     * @param string $message Flash message content
     * @return ResponseInterface
     */
    public function redirectWithFlash(ResponseInterface $response, string $url, string $type, string $message): ResponseInterface
    {
        $this->session->getFlash()->add($type, $message);

        return $response
            ->withStatus(302)
            ->withHeader('Location', $url);
    }
}
