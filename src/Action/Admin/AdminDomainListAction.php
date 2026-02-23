<?php

declare(strict_types=1);

namespace App\Action\Admin;

use App\Domain\Domain\Repository\DomainRepository;
use App\Responder\HtmlResponder;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AdminDomainListAction
{
    public function __construct(
        private readonly HtmlResponder $responder,
        private readonly DomainRepository $domainRepository,
    ) {}

    public function __invoke(Request $request, Response $response, array $args = []): Response
    {
        $domains = $this->domainRepository->findAll();

        $domainsArray = array_map(function ($domain) {
            $data = $domain->toArray();
            $data['link_count'] = $this->domainRepository->countLinksUsingDomain($domain->id);

            return $data;
        }, $domains);

        return $this->responder->render($response, 'admin/domains.twig', [
            'domains' => $domainsArray,
        ]);
    }
}
