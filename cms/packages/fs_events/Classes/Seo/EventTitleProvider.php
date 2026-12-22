<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Seo;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\PageTitle\AbstractPageTitleProvider;

#[Autoconfigure(public: true)]
final class EventTitleProvider extends AbstractPageTitleProvider
{
    public function setTitle(string $title): void
    {
        $this->title = $title;
    }
}
