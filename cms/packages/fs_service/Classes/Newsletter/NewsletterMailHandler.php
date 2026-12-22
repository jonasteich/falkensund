<?php

declare(strict_types=1);

namespace Falkensund\FsService\Newsletter;

use Falkensund\FsCore\Routing\FrontendUrlGenerator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\TemplatedEmailFactory;
use TYPO3\CMS\Core\Site\SiteFinder;

#[AsMessageHandler]
final readonly class NewsletterMailHandler
{
    public function __construct(
        private NewsletterService $newsletter,
        private SiteFinder $siteFinder,
        private FrontendUrlGenerator $urls,
        private TemplatedEmailFactory $emailFactory,
        private LanguageServiceFactory $languageServiceFactory,
        private MailerInterface $mailer,
    ) {}

    public function __invoke(NewsletterMail $message): void
    {
        $subscription = $this->newsletter->find($message->subscription);
        if ($subscription === null) {
            return;
        }
        $site = $this->siteFinder->getSiteByIdentifier($subscription->site);
        $language = $site->getLanguageById($subscription->language);
        $languageService = $this->languageServiceFactory->createFromSiteLanguage($language);
        $label = static fn(string $key): string => $languageService->sL('fs_service.mail:' . $key);
        $page = (int)$site->getSettings()->get('falkensund.service.newsletterPid', 0) ?: $site->getRootPageId();
        $url = $this->urls->page($site, $language, $page) . '#newsletter=' . $this->newsletter->createToken($subscription);

        $email = $this->emailFactory->create()
            ->to($subscription->email)
            ->subject($label($message->type . '.subject'))
            ->setTemplate('Newsletter')
            ->assignMultiple([
                'languageKey' => $language->getLocale()->getLanguageCode(),
                'headline' => $label($message->type . '.subject'),
                'greeting' => $label('greeting'),
                'text' => $label($message->type . '.text'),
                'action' => $label($message->type . '.action'),
                'actionUrl' => $url,
                'siteName' => $language->getWebsiteTitle(),
            ]);
        $this->mailer->send($email);
    }
}
