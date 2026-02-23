<?php

/**
 * API link QR code action.
 *
 * Generates a QR code for a shortened URL in PNG or SVG format.
 */

declare(strict_types=1);

namespace App\Action\Api\Link;

use App\Domain\Url\Repository\UrlRepository;
use App\Factory\QrCodeFactory;
use App\Responder\JsonResponder;
use App\Service\SiteSettingsReader;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiLinkQrAction
{
    /**
     * @param JsonResponder        $responder     The JSON API responder.
     * @param UrlRepository        $urlRepository The URL persistence layer.
     * @param QrCodeFactory        $qrCodeFactory The QR code generator.
     * @param SiteSettingsReader   $siteSettings  The site settings reader.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UrlRepository $urlRepository,
        private readonly QrCodeFactory $qrCodeFactory,
        private readonly SiteSettingsReader $siteSettings,
    ) {
    }

    /**
     * Generate a QR code for a shortened URL.
     *
     * Supports query parameters: format (png|svg, default "png"), size
     * (default 300), foreground (hex color, default "#000000"), and
     * background (hex color, default "#ffffff").
     *
     * When the Accept header prefers an image content type, the raw image
     * is returned directly. Otherwise, a JSON response with a base64 data
     * URI is returned.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments containing "code".
     *
     * @return ResponseInterface Image or JSON response with QR code data.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $userId = (int) $request->getAttribute('uid');
        $code = (string) ($args['code'] ?? '');
        $params = $request->getQueryParams();

        $link = $this->urlRepository->findByShortCode($code);

        if ($link === null) {
            return $this->responder->error(
                $response,
                404,
                'Not Found',
                'The requested link was not found.',
            );
        }

        if ($link->userId !== $userId) {
            return $this->responder->error(
                $response,
                403,
                'Forbidden',
                'You do not have permission to access this link.',
            );
        }

        $format = (string) ($params['format'] ?? 'png');
        $size = max(50, min(1000, (int) ($params['size'] ?? 300)));
        $foreground = (string) ($params['foreground'] ?? '#000000');
        $background = (string) ($params['background'] ?? '#ffffff');

        $shortUrl = $this->siteSettings->buildShortUrl($link->customAlias ?? $link->shortCode, $link->domainId);

        $accept = $request->getHeaderLine('Accept');
        $wantsImage = str_contains($accept, 'image/png')
            || str_contains($accept, 'image/svg+xml')
            || str_contains($accept, 'image/*');

        if ($wantsImage) {
            return $this->serveImage($response, $shortUrl, $format, $size, $foreground, $background);
        }

        return $this->serveJson($response, $shortUrl, $format, $size, $foreground, $background);
    }

    /**
     * Serve the QR code as a raw image response.
     *
     * @param ResponseInterface $response   The HTTP response.
     * @param string            $url        The URL to encode.
     * @param string            $format     Image format (png or svg).
     * @param int               $size       Image size in pixels.
     * @param string            $foreground Foreground hex color.
     * @param string            $background Background hex color.
     *
     * @return ResponseInterface The image response.
     */
    private function serveImage(
        ResponseInterface $response,
        string $url,
        string $format,
        int $size,
        string $foreground,
        string $background,
    ): ResponseInterface {
        if ($format === 'svg') {
            $imageData = $this->qrCodeFactory->createSvg($url, $size, $foreground, $background);
            $contentType = 'image/svg+xml';
        } else {
            $imageData = $this->qrCodeFactory->createPng($url, $size, $foreground, $background);
            $contentType = 'image/png';
        }

        $response->getBody()->write($imageData);

        return $response
            ->withHeader('Content-Type', $contentType)
            ->withHeader('Content-Length', (string) strlen($imageData));
    }

    /**
     * Serve the QR code as a JSON response with a base64 data URI.
     *
     * @param ResponseInterface $response   The HTTP response.
     * @param string            $url        The URL to encode.
     * @param string            $format     Image format (png or svg).
     * @param int               $size       Image size in pixels.
     * @param string            $foreground Foreground hex color.
     * @param string            $background Background hex color.
     *
     * @return ResponseInterface The JSON response.
     */
    private function serveJson(
        ResponseInterface $response,
        string $url,
        string $format,
        int $size,
        string $foreground,
        string $background,
    ): ResponseInterface {
        if ($format === 'svg') {
            $imageData = $this->qrCodeFactory->createSvg($url, $size, $foreground, $background);
            $mimeType = 'image/svg+xml';
        } else {
            $imageData = $this->qrCodeFactory->createPng($url, $size, $foreground, $background);
            $mimeType = 'image/png';
        }

        $dataUri = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);

        return $this->responder->json($response, [
            'qr_code' => $dataUri,
            'format' => $format,
            'size' => $size,
        ]);
    }
}
