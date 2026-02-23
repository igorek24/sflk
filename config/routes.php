<?php

/**
 * Application route definitions.
 *
 * All routes use Single Action Controllers (ADR pattern).
 * No closures — every handler is a fully qualified class name.
 */

declare(strict_types=1);

use App\Action\Admin\AdminApiKeyDeleteAction;
use App\Action\Admin\AdminApiKeyListAction;
use App\Action\Admin\AdminDashboardAction;
use App\Action\Admin\AdminDomainCreateAction;
use App\Action\Admin\AdminDomainCreateSubmitAction;
use App\Action\Admin\AdminDomainDeleteAction;
use App\Action\Admin\AdminDomainEditAction;
use App\Action\Admin\AdminDomainEditSubmitAction;
use App\Action\Admin\AdminDomainListAction;
use App\Action\Admin\AdminDomainSetDefaultAction;
use App\Action\Admin\AdminLinkListAction;
use App\Action\Admin\AdminLogViewerAction;
use App\Action\Admin\AdminSettingsAction;
use App\Action\Admin\AdminSettingsUpdateAction;
use App\Action\Admin\AdminTestEmailAction;
use App\Action\Admin\AdminUserBanAction;
use App\Action\Admin\AdminUserDeleteAction;
use App\Action\Admin\AdminUserExpiryExemptAction;
use App\Action\Admin\AdminUserRateLimitExemptAction;
use App\Action\Admin\AdminUserListAction;
use App\Action\Admin\AdminUserPromoteAction;
use App\Action\Api\Admin\AdminApiKeyListAction as ApiAdminApiKeyListAction;
use App\Action\Api\Analytics\LinkStatsAction;
use App\Action\Api\Auth\ApiLoginAction;
use App\Action\Api\Auth\ApiLogoutAction;
use App\Action\Api\Auth\ApiRefreshAction;
use App\Action\Api\Auth\ApiRegisterAction;
use App\Action\Api\Link\ApiLinkCreateAction;
use App\Action\Api\Link\ApiLinkDeleteAction;
use App\Action\Api\Link\ApiLinkListAction;
use App\Action\Api\Link\ApiLinkQrAction;
use App\Action\Api\Link\ApiLinkShowAction;
use App\Action\Api\Link\ApiLinkUpdateAction;
use App\Action\Api\User\ApiKeyCreateAction;
use App\Action\Api\User\ApiKeyDeleteAction;
use App\Action\Api\User\ApiKeyListAction;
use App\Action\Api\User\ApiKeyPermanentDeleteAction;
use App\Action\Api\User\ApiProfileAction;
use App\Action\Api\User\ApiProfileUpdateAction;
use App\Action\Auth\LoginAction;
use App\Action\Auth\LoginSubmitAction;
use App\Action\Auth\LogoutAction;
use App\Action\Auth\PasswordResetAction;
use App\Action\Auth\PasswordResetRequestAction;
use App\Action\Auth\PasswordResetSubmitAction;
use App\Action\Auth\RegisterAction;
use App\Action\Auth\RegisterSubmitAction;
use App\Action\Auth\VerifyEmailAction;
use App\Action\Api\Auth\ApiVerifyEmailAction;
use App\Action\Api\Admin\AdminSendTestEmailAction;
use App\Action\Dashboard\ApiKeysAction;
use App\Action\Dashboard\ApiKeyCreateAction as DashboardApiKeyCreateAction;
use App\Action\Dashboard\ApiKeyDeleteAction as DashboardApiKeyDeleteAction;
use App\Action\Dashboard\ApiKeyPermanentDeleteAction as DashboardApiKeyPermanentDeleteAction;
use App\Action\Dashboard\LinkAnalyticsAction;
use App\Action\Dashboard\LinkCreateAction;
use App\Action\Dashboard\LinkCreateSubmitAction;
use App\Action\Dashboard\LinkDeleteAction;
use App\Action\Dashboard\LinkEditAction;
use App\Action\Dashboard\LinkEditSubmitAction;
use App\Action\Dashboard\LinkListAction;
use App\Action\Dashboard\LinkQrAction;
use App\Action\Dashboard\LinkToggleAction;
use App\Action\Dashboard\OverviewAction;
use App\Action\Dashboard\SettingsAction;
use App\Action\Dashboard\SettingsUpdateAction;
use App\Action\Home\HomeAction;
use App\Action\Home\HomeShortenAction;
use App\Action\Link\LinkPasswordAction;
use App\Action\Link\LinkPasswordSubmitAction;
use App\Action\Link\RedirectAction;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\JwtAdminMiddleware;
use App\Middleware\JwtAuthMiddleware;
use App\Middleware\RateLimitMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    // Health check
    $app->get('/api/v1/health', \App\Action\Api\HealthAction::class);

    // ── Public Routes ──────────────────────────────────────────────

    $app->get('/', HomeAction::class);
    $app->post('/', HomeShortenAction::class);

    // Auth routes
    $app->get('/login', LoginAction::class);
    $app->post('/login', LoginSubmitAction::class);
    $app->get('/register', RegisterAction::class);
    $app->post('/register', RegisterSubmitAction::class);
    $app->map(['GET', 'POST'], '/logout', LogoutAction::class);
    $app->get('/password-reset', PasswordResetRequestAction::class);
    $app->post('/password-reset', PasswordResetAction::class);
    $app->get('/password-reset/{token}', PasswordResetAction::class);
    $app->post('/password-reset/{token}', PasswordResetSubmitAction::class);
    $app->get('/verify-email/{token}', VerifyEmailAction::class);

    // ── Dashboard Routes (authenticated users) ─────────────────────

    $app->group('/dashboard', function (RouteCollectorProxy $group) {
        $group->get('', OverviewAction::class);
        $group->get('/links', LinkListAction::class);
        $group->get('/links/create', LinkCreateAction::class);
        $group->post('/links/create', LinkCreateSubmitAction::class);
        $group->get('/links/{code}/edit', LinkEditAction::class);
        $group->post('/links/{code}/edit', LinkEditSubmitAction::class);
        $group->post('/links/{code}/delete', LinkDeleteAction::class);
        $group->post('/links/{code}/toggle', LinkToggleAction::class);
        $group->get('/links/{code}/analytics', LinkAnalyticsAction::class);
        $group->get('/links/{code}/qr', LinkQrAction::class);
        $group->get('/api-keys', ApiKeysAction::class);
        $group->post('/api-keys', DashboardApiKeyCreateAction::class);
        $group->post('/api-keys/{id}/delete', DashboardApiKeyDeleteAction::class);
        $group->post('/api-keys/{id}/permanent-delete', DashboardApiKeyPermanentDeleteAction::class);
        $group->get('/settings', SettingsAction::class);
        $group->post('/settings', SettingsUpdateAction::class);
    })->add(AuthMiddleware::class);

    // ── Admin Routes ───────────────────────────────────────────────

    $app->group('/admin', function (RouteCollectorProxy $group) {
        $group->get('', AdminDashboardAction::class);
        $group->get('/users', AdminUserListAction::class);
        $group->post('/users/{id}/ban', AdminUserBanAction::class);
        $group->post('/users/{id}/promote', AdminUserPromoteAction::class);
        $group->post('/users/{id}/demote', AdminUserPromoteAction::class);
        $group->post('/users/{id}/toggle-expiry-exempt', AdminUserExpiryExemptAction::class);
        $group->post('/users/{id}/toggle-rate-limit-exempt', AdminUserRateLimitExemptAction::class);
        $group->post('/users/{id}/delete', AdminUserDeleteAction::class);
        $group->get('/links', AdminLinkListAction::class);
        $group->get('/domains', AdminDomainListAction::class);
        $group->get('/domains/create', AdminDomainCreateAction::class);
        $group->post('/domains/create', AdminDomainCreateSubmitAction::class);
        $group->get('/domains/{id}/edit', AdminDomainEditAction::class);
        $group->post('/domains/{id}/edit', AdminDomainEditSubmitAction::class);
        $group->post('/domains/{id}/delete', AdminDomainDeleteAction::class);
        $group->post('/domains/{id}/set-default', AdminDomainSetDefaultAction::class);
        $group->get('/api-keys', AdminApiKeyListAction::class);
        $group->post('/api-keys/{id}/delete', AdminApiKeyDeleteAction::class);
        $group->get('/settings', AdminSettingsAction::class);
        $group->post('/settings', AdminSettingsUpdateAction::class);
        $group->get('/logs', AdminLogViewerAction::class);
        $group->post('/test-email', AdminTestEmailAction::class);
    })->add(AdminAuthMiddleware::class);

    // ── API Routes (public auth endpoints) ─────────────────────────

    $app->group('/api/v1', function (RouteCollectorProxy $group) {
        // Auth (public)
        $group->post('/auth/register', ApiRegisterAction::class);
        $group->post('/auth/login', ApiLoginAction::class);
        $group->post('/auth/refresh', ApiRefreshAction::class);
        $group->post('/auth/logout', ApiLogoutAction::class);
        $group->get('/auth/verify-email/{token}', ApiVerifyEmailAction::class);
    });

    // ── API Routes (protected) ─────────────────────────────────────

    $app->group('/api/v1', function (RouteCollectorProxy $group) {
        // Links
        $group->get('/links', ApiLinkListAction::class);
        $group->post('/links', ApiLinkCreateAction::class);
        $group->get('/links/{code}', ApiLinkShowAction::class);
        $group->put('/links/{code}', ApiLinkUpdateAction::class);
        $group->delete('/links/{code}', ApiLinkDeleteAction::class);

        // Analytics
        $group->get('/links/{code}/stats', LinkStatsAction::class);

        // QR
        $group->get('/links/{code}/qr', ApiLinkQrAction::class);

        // User
        $group->get('/user/profile', ApiProfileAction::class);
        $group->put('/user/profile', ApiProfileUpdateAction::class);
        $group->get('/user/api-keys', ApiKeyListAction::class);
        $group->post('/user/api-keys', ApiKeyCreateAction::class);
        $group->delete('/user/api-keys/{id}', ApiKeyDeleteAction::class);
        $group->delete('/user/api-keys/{id}/permanent', ApiKeyPermanentDeleteAction::class);
    })->add(RateLimitMiddleware::class)->add(JwtAuthMiddleware::class);

    // ── API Routes (admin, protected) ─────────────────────────────

    $app->group('/api/v1/admin', function (RouteCollectorProxy $group) {
        $group->get('/api-keys', ApiAdminApiKeyListAction::class);
        $group->post('/test-email', AdminSendTestEmailAction::class);
    })->add(JwtAdminMiddleware::class)->add(JwtAuthMiddleware::class);

    // ── Link Password Page ─────────────────────────────────────────
    $app->get('/p/{code}', LinkPasswordAction::class);
    $app->post('/p/{code}', LinkPasswordSubmitAction::class);

    // ── Short URL Redirect (MUST be last — catch-all) ──────────────
    $app->get('/{code:[A-Za-z0-9\-]{3,50}}', RedirectAction::class);
};
