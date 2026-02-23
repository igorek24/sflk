<?php

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\Domain\Repository\DomainRepository;
use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminDomainSetDefaultAction
{
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly DomainRepository $domainRepository,
    ) {}

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $domain = $this->domainRepository->findById($id);

        if ($domain === null) {
            return $this->responder->redirectWithFlash(
                $response,
                '/admin/domains',
                'error',
                'Domain not found.',
            );
        }

        $this->domainRepository->setDefault($id);

        return $this->responder->redirectWithFlash(
            $response,
            '/admin/domains',
            'success',
            sprintf('"%s" is now the default domain.', $domain->domain),
        );
    }
}
