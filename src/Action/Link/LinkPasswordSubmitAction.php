<?php

/**
 * Link password verification action.
 *
 * Verifies the password for a password-protected short URL.
 * On success, records a click and redirects to the original URL.
 * On failure, redirects back to the password form with an error flash.
 */

declare(strict_types=1);

namespace App\Action\Link;

use App\Domain\Url\Service\UrlRedirector;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkPasswordSubmitAction
{
    /**
     * @param HtmlResponder  $responder     The HTML responder for redirecting.
     * @param SessionInterface $session     The session manager.
     * @param UrlRedirector  $urlRedirector The URL redirect service.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRedirector $urlRedirector,
    ) {}

    /**
     * Verify the password and redirect to the original URL.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'code'.
     *
     * @return Response A 302 redirect to the original URL or back to the password form.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $code = $args['code'] ?? '';
        $data = (array) $request->getParsedBody();
        $password = (string) ($data['password'] ?? '');

        $url = $this->urlRedirector->resolve($code);

        if ($url === null) {
            return $this->responder->redirectWithFlash(
                $response,
                '/p/' . $code,
                'error',
                'Link not found.',
            );
        }

        if (!$this->urlRedirector->verifyPassword($url, $password)) {
            return $this->responder->redirectWithFlash(
                $response,
                '/p/' . $code,
                'error',
                'Incorrect password. Please try again.',
            );
        }

        // Record the click
        $userAgent = $request->getHeaderLine('User-Agent') ?: null;
        $referer = $request->getHeaderLine('Referer') ?: null;
        $ip = $request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1';

        $this->urlRedirector->recordClick(
            urlId: $url->id,
            ip: $ip,
            userAgent: $userAgent,
            referer: $referer,
            countryCode: null,
            countryName: null,
            city: null,
            deviceType: null,
            browser: null,
            os: null,
        );

        return $this->responder->redirect($response, $url->originalUrl);
    }
}
