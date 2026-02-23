<?php

/**
 * Home shorten action.
 *
 * Handles anonymous URL shortening from the homepage form.
 */

declare(strict_types=1);

namespace App\Action\Home;

use App\Domain\Url\Service\UrlShortener;
use App\Factory\QrCodeFactory;
use App\Responder\HtmlResponder;
use App\Service\SiteSettingsReader;
use App\Support\ValidationException;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class HomeShortenAction
{
    /**
     * @param HtmlResponder           $responder      The HTML responder for rendering templates.
     * @param UrlShortener            $urlShortener   The URL shortening service.
     * @param QrCodeFactory           $qrCodeFactory  The QR code generation factory.
     * @param SessionInterface        $session        The session manager.
     * @param SiteSettingsReader      $siteSettings   The site settings reader.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UrlShortener $urlShortener,
        private readonly QrCodeFactory $qrCodeFactory,
        private readonly SessionInterface $session,
        private readonly SiteSettingsReader $siteSettings,
    ) {}

    /**
     * Handle anonymous URL shortening.
     *
     * Validates the submitted URL, creates a short link, generates a QR code,
     * and renders the result page. On validation failure the middleware handles
     * the redirect with flash errors.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     *
     * @return Response The rendered result page or redirect on failure.
     *
     * @throws ValidationException When input validation fails (handled by middleware).
     */
    public function __invoke(Request $request, Response $response): Response
    {
        $body = (array) $request->getParsedBody();

        $data = [
            'original_url' => trim((string) ($body['url'] ?? $body['original_url'] ?? '')),
        ];

        $userId = $this->session->get('user_id');

        $urlData = $this->urlShortener->createShortUrl(
            $data,
            $userId !== null ? (int) $userId : null,
        );

        $shortUrl = $this->siteSettings->buildShortUrl($urlData->customAlias ?? $urlData->shortCode);

        $qrCodeDataUri = $this->qrCodeFactory->createDataUri($shortUrl);

        return $this->responder->render($response, 'home/result.twig', [
            'short_url' => $shortUrl,
            'original_url' => $urlData->originalUrl,
            'short_code' => $urlData->shortCode,
            'qr_code_data_uri' => $qrCodeDataUri,
            'expires_at' => $urlData->expiresAt,
        ]);
    }
}
