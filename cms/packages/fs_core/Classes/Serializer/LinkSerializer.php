<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Serializer;

use TYPO3\CMS\Core\LinkHandling\TypoLinkCodecService;
use TYPO3\CMS\Core\LinkHandling\TypolinkParameter;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Typolink\LinkFactory;
use TYPO3\CMS\Frontend\Typolink\UnableToLinkException;

final readonly class LinkSerializer
{
    public function __construct(
        private LinkFactory $linkFactory,
        private TypoLinkCodecService $codec,
    ) {}

    /**
     * @return array{href: string, type: string, target: string|null, title: string|null, text: string|null}|null
     *         null when empty or not linkable (hidden, deleted, not translated, access restricted)
     */
    public function serialize(TypolinkParameter|string|null $link, ContentObjectRenderer $cObj): ?array
    {
        $parameter = $link instanceof TypolinkParameter ? $this->codec->encode($link->toArray()) : (string)$link;
        if (trim($parameter) === '') {
            return null;
        }
        try {
            $result = $this->linkFactory->create('', ['parameter' => $parameter], $cObj);
        } catch (UnableToLinkException) {
            return null;
        }
        if ($result->getUrl() === '') {
            return null;
        }
        return [
            'href' => $result->getUrl(),
            'type' => $result->getType(),
            'target' => $result->getTarget() ?: null,
            'title' => $result->getAttribute('title'),
            'text' => $result->getLinkText() ?: null,
        ];
    }
}
