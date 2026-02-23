<?php

declare(strict_types=1);

namespace App\Action\Admin;

use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminDomainCreateAction
{
    public function __construct(
        private readonly HtmlResponder $responder,
    ) {}

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        return $this->responder->render($response, 'admin/domain-form.twig', [
            'mode' => 'create',
        ]);
    }
}
