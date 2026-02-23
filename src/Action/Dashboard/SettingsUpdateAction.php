<?php

/**
 * Dashboard settings update action.
 *
 * Handles the POST request to update the authenticated user's
 * profile settings and synchronizes session data when the
 * username or email changes.
 */

declare(strict_types=1);

namespace App\Action\Dashboard;

use App\Domain\User\Service\UserUpdater;
use App\Responder\HtmlResponder;
use Odan\Session\SessionInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;

final class SettingsUpdateAction
{
    private const AVATAR_MAX_SIZE = 2 * 1024 * 1024; // 2 MB
    private const AVATAR_ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    /**
     * @param HtmlResponder    $responder   The HTML responder for redirecting.
     * @param SessionInterface $session     The session manager.
     * @param UserUpdater      $userUpdater The user update service.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly SessionInterface $session,
        private readonly UserUpdater $userUpdater,
    ) {}

    /**
     * Handle settings update form submission.
     *
     * @param Request  $request  The incoming HTTP request.
     * @param Response $response The HTTP response.
     * @param array<string, string> $args Route arguments.
     *
     * @return Response A redirect response to the settings page.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $userId = (int) $request->getAttribute('uid');
        $data = (array) $request->getParsedBody();

        // Handle avatar upload
        $uploadedFiles = $request->getUploadedFiles();
        $avatarFile = $uploadedFiles['avatar'] ?? null;

        if ($avatarFile instanceof UploadedFileInterface && $avatarFile->getError() === UPLOAD_ERR_OK) {
            $avatarResult = $this->processAvatarUpload($avatarFile, $userId);

            if (isset($avatarResult['error'])) {
                return $this->responder->redirectWithFlash(
                    $response,
                    '/dashboard/settings',
                    'error',
                    $avatarResult['error'],
                );
            }

            $data['avatar_path'] = $avatarResult['path'];
        } elseif (!empty($data['remove_avatar'])) {
            // Delete the file on disk
            $oldAvatarPath = $this->session->get('avatar_path');
            if ($oldAvatarPath) {
                $oldFullPath = __DIR__ . '/../../../public/' . $oldAvatarPath;
                if (is_file($oldFullPath)) {
                    unlink($oldFullPath);
                }
            }
            $data['avatar_path'] = null;
        }

        // Handle disable_gravatar toggle (checkbox sends '1' when checked, absent when not)
        if (array_key_exists('disable_gravatar', $data)) {
            $data['disable_gravatar'] = !empty($data['disable_gravatar']) ? 1 : 0;
        }

        $updatedUser = $this->userUpdater->updateProfile($userId, $data);

        // Synchronize session data if username or email changed
        if (isset($data['username'])) {
            $this->session->set('username', $updatedUser->username);
        }

        if (isset($data['email'])) {
            $this->session->set('user_email', $updatedUser->email);
        }

        // Synchronize avatar/gravatar session data
        $this->session->set('avatar_path', $updatedUser->avatarPath);
        $this->session->set('disable_gravatar', $updatedUser->disableGravatar);

        return $this->responder->redirectWithFlash(
            $response,
            '/dashboard/settings',
            'success',
            'Settings updated successfully.',
        );
    }

    /**
     * Process and save the uploaded avatar file.
     *
     * @return array{path: string}|array{error: string}
     */
    private function processAvatarUpload(UploadedFileInterface $file, int $userId): array
    {
        // Validate file size
        if ($file->getSize() > self::AVATAR_MAX_SIZE) {
            return ['error' => 'Avatar image must be 2 MB or smaller.'];
        }

        // Validate MIME type
        $mimeType = $file->getClientMediaType();
        if (!isset(self::AVATAR_ALLOWED_TYPES[$mimeType])) {
            return ['error' => 'Avatar must be a JPEG, PNG, GIF, or WebP image.'];
        }

        $extension = self::AVATAR_ALLOWED_TYPES[$mimeType];
        $uploadDir = __DIR__ . '/../../../public/uploads/avatars';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Delete old avatar if exists
        $oldAvatarPath = $this->session->get('avatar_path');
        if ($oldAvatarPath) {
            $oldFullPath = __DIR__ . '/../../../public/' . $oldAvatarPath;
            if (is_file($oldFullPath)) {
                unlink($oldFullPath);
            }
        }

        // Generate unique filename
        $filename = sprintf('%d_%s.%s', $userId, bin2hex(random_bytes(8)), $extension);
        $relativePath = 'uploads/avatars/' . $filename;
        $fullPath = $uploadDir . '/' . $filename;

        $file->moveTo($fullPath);

        return ['path' => $relativePath];
    }
}
