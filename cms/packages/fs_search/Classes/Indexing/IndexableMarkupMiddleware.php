<?php

declare(strict_types=1);

namespace Falkensund\FsSearch\Indexing;

use ApacheSolrForTypo3\Solr\IndexQueue\IndexingInstructions;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\HtmlResponse;

/**
 * EXT:solr renders pages in-process and extracts text from HTML between TYPO3SEARCH markers.
 * The headless page is JSON, so indexing sub-requests (and only those) get a converted response.
 */
final readonly class IndexableMarkupMiddleware implements MiddlewareInterface
{
    public function __construct(private PageText $pageText) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $instructions = $request->getAttribute('solr.indexingInstructions');
        if (!$instructions instanceof IndexingInstructions
            || $instructions->getAction() !== IndexingInstructions::ACTION_INDEX_PAGE
            || $response->getStatusCode() !== 200
        ) {
            return $response;
        }
        $page = json_decode((string)$response->getBody(), true);
        if (!is_array($page)) {
            return $response;
        }
        return new HtmlResponse(
            '<html><body><!--TYPO3SEARCH_begin-->' . $this->pageText->toMarkup($page) . '<!--TYPO3SEARCH_end--></body></html>'
        );
    }
}
