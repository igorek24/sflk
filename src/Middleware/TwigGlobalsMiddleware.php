<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Domain\User\Repository\UserRepository;
use App\Service\SiteSettingsReader;
use Odan\Session\SessionInterface;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Views\Twig;

/**
 * Injects CSRF tokens, current path, user data, and flash old input
 * into the Twig environment as globals available in all templates.
 *
 * Must run inside (after) the Session+CSRF middleware so that
 * CSRF request attributes are already set.
 */
final class TwigGlobalsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Twig $twig,
        private readonly SessionInterface $session,
        private readonly PDO $pdo,
        private readonly UserRepository $userRepository,
        private readonly SiteSettingsReader $siteSettings,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $env = $this->twig->getEnvironment();

        // CSRF tokens (set by slim/csrf Guard as request attributes)
        $env->addGlobal('csrf_name', $request->getAttribute('csrf_name', ''));
        $env->addGlobal('csrf_value', $request->getAttribute('csrf_value', ''));

        // Current path for active nav highlighting
        $env->addGlobal('current_path', $request->getUri()->getPath());

        // Flash old input as top-level variable
        $flash = $this->session->getFlash();
        $old = $flash->get('old');
        $env->addGlobal('old', is_array($old) ? $old : []);

        // Override app_name and app_url with DB values (per-request freshness)
        $env->addGlobal('app_name', $this->siteSettings->getAppName());
        $env->addGlobal('app_url', $this->siteSettings->getAppUrl());

        // User data — null when not authenticated
        $userId = $this->session->get('user_id');
        if ($userId !== null) {
            $role = $this->session->get('user_role', 'user');
            $isExpiryExempt = $role === 'admin';

            if (!$isExpiryExempt) {
                $userData = $this->userRepository->findById((int) $userId);
                if ($userData !== null) {
                    $isExpiryExempt = $userData->customAliasExpiryExempt;
                }
            }

            // Build avatar URL: custom upload, Gravatar fallback, or null
            $avatarPath = $this->session->get('avatar_path');
            $disableGravatar = (bool) $this->session->get('disable_gravatar', false);
            if ($avatarPath) {
                $avatarUrl = '/' . $avatarPath;
            } elseif (!$disableGravatar) {
                $email = strtolower(trim((string) $this->session->get('user_email')));
                $avatarUrl = 'https://www.gravatar.com/avatar/' . md5($email) . '?s=80&d=mp';
            } else {
                $avatarUrl = null;
            }

            $env->addGlobal('user', [
                'id' => (int) $userId,
                'username' => $this->session->get('username'),
                'email' => $this->session->get('user_email'),
                'role' => $role,
                'avatar_path' => $avatarPath,
                'avatar_url' => $avatarUrl,
                'disable_gravatar' => $disableGravatar,
                'custom_alias_expiry_exempt' => $isExpiryExempt,
            ]);
        } else {
            $env->addGlobal('user', null);
        }

        // Site settings for template notices
        $stmt = $this->pdo->prepare(
            'SELECT `key`, `value` FROM site_settings WHERE `key` IN (:k1, :k2)',
        );
        // PDO doesn't expand IN() with named params; use two queries
        $siteSettings = [];
        foreach (['force_custom_alias_expiry', 'custom_alias_expiry_days', 'ga_measurement_id', 'matomo_url', 'matomo_site_id', 'site_tagline'] as $key) {
            $stmt = $this->pdo->prepare('SELECT `value` FROM site_settings WHERE `key` = :k');
            $stmt->execute(['k' => $key]);
            $val = $stmt->fetchColumn();
            if ($val !== false) {
                $siteSettings[$key] = $val;
            }
        }
        $env->addGlobal('site_settings', $siteSettings);

        return $handler->handle($request);
    }
}
