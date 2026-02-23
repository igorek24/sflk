<?php

/**
 * API registration action.
 *
 * Registers a new user account and returns the created user data.
 */

declare(strict_types=1);

namespace App\Action\Api\Auth;

use App\Domain\User\Service\UserRegistrar;
use App\Responder\JsonResponder;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ApiRegisterAction
{
    /**
     * @param JsonResponder $responder The JSON API responder.
     * @param UserRegistrar $registrar The user registration service.
     * @param PDO           $pdo       Database connection.
     */
    public function __construct(
        private readonly JsonResponder $responder,
        private readonly UserRegistrar $registrar,
        private readonly PDO $pdo,
    ) {}

    /**
     * Register a new user account.
     *
     * @param Request           $request  The incoming HTTP request.
     * @param ResponseInterface $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return ResponseInterface JSON response with created user data.
     */
    public function __invoke(Request $request, ResponseInterface $response, array $args = []): ResponseInterface
    {
        $body = (array) $request->getParsedBody();

        $user = $this->registrar->register($body);

        $requireVerify = $this->getRequireEmailVerify();

        $data = [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->isActive,
            'created_at' => $user->createdAt,
        ];

        if ($requireVerify) {
            $data['email_verified'] = false;
            $data['message'] = 'Account created. Please check your email to verify your address.';
        }

        return $this->responder->created($response, $data);
    }

    private function getRequireEmailVerify(): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT `value` FROM site_settings WHERE `key` = 'require_email_verify'",
        );
        $stmt->execute();
        $value = $stmt->fetchColumn();

        return $value !== false && filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
