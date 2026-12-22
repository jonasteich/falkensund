<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Error;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Error\PageErrorHandler\PageErrorHandlerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Frontend\Page\PageAccessFailureReasons;

/**
 * Error pages are rendered by the frontend application. TYPO3 only states what happened.
 */
final readonly class JsonErrorHandler implements PageErrorHandlerInterface
{
    /**
     * @param array<string, mixed> $configuration The error handler entry of the site, passed by the core
     */
    public function __construct(private int $statusCode, array $configuration = []) {}

    /**
     * @param array<string, mixed> $reasons
     */
    public function handlePageError(ServerRequestInterface $request, string $message, array $reasons = []): ResponseInterface
    {
        $code = $reasons['code'] ?? '';
        return new JsonResponse(
            [
                'type' => 'Error',
                'status' => $this->statusCode,
                'loginRequired' => $this->statusCode === 403 && $code === PageAccessFailureReasons::ACCESS_DENIED_PAGE_NOT_RESOLVED
                    || isset($reasons['fe_group']),
            ],
            $this->statusCode,
            ['Cache-Control' => 'private, no-store']
        );
    }
}
