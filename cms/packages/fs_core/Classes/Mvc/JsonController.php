<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Mvc;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Error\Error;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Mvc\View\JsonView;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * Base for Extbase plugins in a headless page: every action returns JSON, validation errors as 422.
 */
abstract class JsonController extends ActionController
{
    protected ?string $defaultViewObjectName = JsonView::class;

    /**
     * @param array<string, mixed> $data
     */
    protected function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->jsonResponse(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES))->withStatus($status);
    }

    /**
     * Sends only this document instead of embedding it into the surrounding page.
     * Extbase does so by itself for status codes from 300 on, but not for successful form submissions.
     *
     * @param array<string, mixed> $data
     */
    protected function bare(array $data, int $status = 200): never
    {
        $this->propagate($this->json($data, $status)->withHeader('Cache-Control', 'private, no-store'));
    }

    /**
     * Links, images and rich text need the content object the plugin runs in. The core always sets it for plugins.
     */
    protected function contentObject(): ContentObjectRenderer
    {
        return $this->request->getAttribute('currentContentObject')
            ?? throw new \LogicException('Plugin rendered without content object', 1766391021);
    }

    protected function propagate(ResponseInterface $response): never
    {
        throw new PropagateResponseException($response, 1766391020);
    }

    /**
     * Page-level 404 through the error handling of the site.
     */
    protected function notFound(string $reason): never
    {
        $this->propagate(GeneralUtility::makeInstance(ErrorController::class)->pageNotFoundAction($this->request, $reason));
    }

    /**
     * Extbase would forward to the referring HTML form. A JSON client needs the errors per property.
     */
    protected function errorAction(): ResponseInterface
    {
        $errors = [];
        foreach ($this->arguments->validate()->getFlattenedErrors() as $path => $propertyErrors) {
            $key = str_contains($path, '.') ? substr($path, strpos($path, '.') + 1) : $path;
            $errors[$key] = array_map(static fn(Error $error): string => $error->getMessage(), $propertyErrors);
        }
        return $this->json(['status' => 'invalid', 'errors' => $errors], 422);
    }
}
