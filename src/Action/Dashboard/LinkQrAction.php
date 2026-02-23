<?php

/**
 * Dashboard link QR code action.
 *
 * Generates and displays a QR code for a specific shortened URL
 * with configurable format, size, and color options.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\Url\Repository\UrlRepository;
use App\Factory\QrCodeFactory;
use App\Responder\HtmlResponder;
use App\Service\SiteSettingsReader;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LinkQrAction
{
    /**
     * @param HtmlResponder      $responder     The HTML responder for rendering templates.
     * @param SessionInterface   $session       The session manager.
     * @param UrlRepository      $urlRepository The URL persistence layer.
     * @param QrCodeFactory      $qrCodeFactory The QR code generation factory.
     * @param SiteSettingsReader $siteSettings  The site settings reader.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRepository $urlRepository,
        private readonly QrCodeFactory $qrCodeFactory,
        private readonly SiteSettingsReader $siteSettings,
    ) {}

    /**
     * Show the QR code page for a specific link.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'code'.
     *
     * @return Response The rendered QR code page or a redirect on error.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $code = $args['code'] ?? '';

        $url = $this->urlRepository->findByShortCode($code);

        if ($url === null || $url->userId !== $userId) {
            return $this->responder->redirectWithFlash(
                $response,
                '/dashboard/links',
                'error',
                'Link not found or access denied.',
            );
        }

        $queryParams = $request->getQueryParams();
        $format = $queryParams['format'] ?? 'png';
        $size = max(100, min(1000, (int) ($queryParams['size'] ?? 300)));
        $foreground = $queryParams['fg'] ?? $queryParams['foreground'] ?? '#000000';
        $background = $queryParams['bg'] ?? $queryParams['background'] ?? '#ffffff';
        $download = ($queryParams['download'] ?? '') === '1';

        // Ensure colors have # prefix
        if (!str_starts_with($foreground, '#')) {
            $foreground = '#' . $foreground;
        }
        if (!str_starts_with($background, '#')) {
            $background = '#' . $background;
        }

        $shortCode = $url->customAlias ?? $url->shortCode;
        $fullShortUrl = $this->siteSettings->buildShortUrl($shortCode, $url->domainId);

        // Download: return raw image with Content-Disposition
        if ($download) {
            $filename = $shortCode . '-qr.' . ($format === 'svg' ? 'svg' : 'png');

            if ($format === 'svg') {
                $content = $this->qrCodeFactory->createSvg($fullShortUrl, $size, $foreground, $background);
                $contentType = 'image/svg+xml';
            } else {
                $content = $this->qrCodeFactory->createPng($fullShortUrl, $size, $foreground, $background);
                $contentType = 'image/png';
            }

            $response->getBody()->write($content);

            return $response
                ->withHeader('Content-Type', $contentType)
                ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        }

        // Generate preview with selected colors
        $pngBytes = $this->qrCodeFactory->createPng($fullShortUrl, $size, $foreground, $background);
        $qrDataUri = 'data:image/png;base64,' . base64_encode($pngBytes);

        // Strip # for template (form values add it back)
        $fgHex = ltrim($foreground, '#');
        $bgHex = ltrim($background, '#');

        return $this->responder->render($response, 'dashboard/qr.twig', [
            'url' => $url->toArray(),
            'qr_data_uri' => $qrDataUri,
            'full_short_url' => $fullShortUrl,
            'format' => $format,
            'size' => $size,
            'fg' => $fgHex,
            'bg' => $bgHex,
        ]);
    }
}
