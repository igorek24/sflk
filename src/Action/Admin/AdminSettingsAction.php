<?php

/**
 * Admin settings display action.
 *
 * Retrieves all site-wide settings from the site_settings table
 * and renders the settings form for administrative configuration.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Responder\HtmlResponder;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminSettingsAction
{
    /**
     * @param HtmlResponder $responder The HTML responder for rendering templates.
     * @param PDO           $pdo       The database connection for direct queries.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly PDO $pdo,
    ) {}

    /**
     * Show the site settings form with current values.
     *
     * Queries the site_settings table and transforms the rows into
     * a key-value map for convenient template access.
     *
     * @param Request               $request  The incoming HTTP request.
     * @param Response              $response The HTTP response.
     * @param array<string, string> $args     Route arguments.
     *
     * @return Response The rendered settings form response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $stmt = $this->pdo->query('SELECT `key`, `value` FROM site_settings ORDER BY `key`');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['key']] = $row['value'];
        }

        return $this->responder->render($response, 'admin/settings.twig', [
            'settings' => $settings,
        ]);
    }
}
