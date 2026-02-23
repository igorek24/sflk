<?php

/**
 * Short URL redirect action.
 *
 * Resolves a short code to its original URL, enforces redirect
 * rules (active status, expiry, click limits, password protection),
 * records click analytics with device/browser/OS detection and
 * optional GeoIP lookup, then issues a 302 redirect.
 */

declare(strict_types=1);

namespace App\Action\Link;

use App\Domain\Url\Service\UrlRedirector;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class RedirectAction
{
    /**
     * @param HtmlResponder  $responder     The HTML responder for rendering error pages and redirecting.
     * @param SessionInterface $session     The session manager.
     * @param UrlRedirector  $urlRedirector The URL redirect service.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UrlRedirector $urlRedirector,
    ) {}

    /**
     * Handle short URL redirect.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments containing 'code'.
     *
     * @return Response A 302 redirect to the original URL, a password page redirect, or a 404 page.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $code = $args['code'] ?? '';

        $url = $this->urlRedirector->resolve($code);

        if ($url === null) {
            return $this->responder->render(
                $response->withStatus(404),
                'error/404.twig',
                ['message' => 'The requested short link was not found.'],
            );
        }

        $redirectCheck = $this->urlRedirector->canRedirect($url);

        if (!$redirectCheck['allowed']) {
            if ($redirectCheck['reason'] === 'password_required') {
                return $this->responder->redirect($response, '/p/' . $code);
            }

            return $this->responder->render(
                $response->withStatus(410),
                'error/gone.twig',
                ['reason' => $redirectCheck['reason']],
            );
        }

        // Parse user agent for device, browser, and OS detection
        $userAgent = $request->getHeaderLine('User-Agent');
        $deviceType = $this->detectDeviceType($userAgent);
        $browser = $this->detectBrowser($userAgent);
        $os = $this->detectOs($userAgent);

        // Attempt GeoIP lookup (graceful failure)
        $countryCode = null;
        $countryName = null;
        $city = null;

        $ip = $request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1';

        try {
            $geoDbPath = __DIR__ . '/../../../data/GeoLite2-City.mmdb';
            if (file_exists($geoDbPath)) {
                $geoReader = new \GeoIp2\Database\Reader($geoDbPath);
                $record = $geoReader->city($ip);
                $countryCode = $record->country->isoCode;
                $countryName = $record->country->name;
                $city = $record->city->name;
            }
        } catch (\Throwable) {
            // GeoIP lookup failed; continue without geographic data
        }

        $referer = $request->getHeaderLine('Referer') ?: null;

        $this->urlRedirector->recordClick(
            urlId: $url->id,
            ip: $ip,
            userAgent: $userAgent ?: null,
            referer: $referer,
            countryCode: $countryCode,
            countryName: $countryName,
            city: $city,
            deviceType: $deviceType,
            browser: $browser,
            os: $os,
        );

        return $this->responder->redirect($response, $url->originalUrl);
    }

    /**
     * Detect the device type from the User-Agent string.
     *
     * @param string $userAgent The raw User-Agent header value.
     *
     * @return string|null The detected device type (desktop, mobile, tablet) or null.
     */
    private function detectDeviceType(string $userAgent): ?string
    {
        if ($userAgent === '') {
            return null;
        }

        $ua = strtolower($userAgent);

        if (str_contains($ua, 'tablet') || str_contains($ua, 'ipad')) {
            return 'tablet';
        }

        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }

    /**
     * Detect the browser name from the User-Agent string.
     *
     * @param string $userAgent The raw User-Agent header value.
     *
     * @return string|null The detected browser name or null.
     */
    private function detectBrowser(string $userAgent): ?string
    {
        if ($userAgent === '') {
            return null;
        }

        $ua = strtolower($userAgent);

        return match (true) {
            str_contains($ua, 'edg/') || str_contains($ua, 'edge') => 'Edge',
            str_contains($ua, 'opr/') || str_contains($ua, 'opera') => 'Opera',
            str_contains($ua, 'chrome') && !str_contains($ua, 'chromium') => 'Chrome',
            str_contains($ua, 'firefox') => 'Firefox',
            str_contains($ua, 'safari') && !str_contains($ua, 'chrome') => 'Safari',
            str_contains($ua, 'msie') || str_contains($ua, 'trident') => 'Internet Explorer',
            default => null,
        };
    }

    /**
     * Detect the operating system from the User-Agent string.
     *
     * @param string $userAgent The raw User-Agent header value.
     *
     * @return string|null The detected operating system name or null.
     */
    private function detectOs(string $userAgent): ?string
    {
        if ($userAgent === '') {
            return null;
        }

        $ua = strtolower($userAgent);

        return match (true) {
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'macintosh') || str_contains($ua, 'mac os') => 'macOS',
            str_contains($ua, 'iphone') || str_contains($ua, 'ipad') => 'iOS',
            str_contains($ua, 'android') => 'Android',
            str_contains($ua, 'linux') => 'Linux',
            str_contains($ua, 'chromeos') || str_contains($ua, 'cros') => 'ChromeOS',
            default => null,
        };
    }
}
