<?php

/**
 * Admin user list action.
 *
 * Displays a paginated, searchable, and filterable list of all
 * registered users for administrative management.
 */

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\User\Repository\UserRepository;
use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminUserListAction
{
    private const int PER_PAGE = 20;

    /**
     * @param HtmlResponder  $responder      The HTML responder for rendering templates.
     * @param UserRepository $userRepository The user persistence layer.
     */
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly UserRepository $userRepository,
    ) {}

    /**
     * Show the paginated list of all users.
     *
     * Supports query parameters:
     * - page:   The current page number (default: 1).
     * - search: A search term matched against username and email.
     * - role:   Filter by user role (e.g. 'user', 'admin').
     *
     * @param Request               $request  The incoming HTTP request.
     * @param Response              $response The HTTP response.
     * @param array<string, string> $args     Route arguments.
     *
     * @return Response The rendered user list response.
     */
    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $queryParams = $request->getQueryParams();

        $page = max(1, (int) ($queryParams['page'] ?? 1));
        $search = $queryParams['search'] ?? null;
        $role = $queryParams['role'] ?? null;

        $offset = ($page - 1) * self::PER_PAGE;

        $users = $this->userRepository->findAll(
            limit: self::PER_PAGE,
            offset: $offset,
            search: $search,
            role: $role,
        );

        $totalUsers = $this->userRepository->countAll(
            search: $search,
            role: $role,
        );

        $totalPages = (int) ceil($totalUsers / self::PER_PAGE);

        $usersArray = array_map(function ($user) {
            $data = $user->toArray();
            if ($user->avatarPath) {
                $data['avatar_url'] = '/' . $user->avatarPath;
            } elseif (!$user->disableGravatar) {
                $data['avatar_url'] = 'https://www.gravatar.com/avatar/' . md5(strtolower(trim($user->email))) . '?s=28&d=mp';
            } else {
                $data['avatar_url'] = null;
            }
            return $data;
        }, $users);

        return $this->responder->render($response, 'admin/users.twig', [
            'users' => $usersArray,
            'pagination' => [
                'currentPage' => $page,
                'per_page' => self::PER_PAGE,
                'total' => $totalUsers,
                'totalPages' => $totalPages,
            ],
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
        ]);
    }
}
