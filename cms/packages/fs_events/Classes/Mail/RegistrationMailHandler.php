<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Mail;

use Falkensund\FsCore\Routing\FrontendUrlGenerator;
use Falkensund\FsEvents\Calendar\IcsBuilder;
use Falkensund\FsEvents\Registration\RegistrationRepository;
use Falkensund\FsEvents\Registration\RegistrationToken;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\TemplatedEmailFactory;
use TYPO3\CMS\Core\Site\SiteFinder;

#[AsMessageHandler]
final readonly class RegistrationMailHandler
{
    public function __construct(
        private RegistrationRepository $registrations,
        private RegistrationToken $token,
        private ConnectionPool $connectionPool,
        private PageRepository $pageRepository,
        private SiteFinder $siteFinder,
        private FrontendUrlGenerator $urls,
        private TemplatedEmailFactory $emailFactory,
        private LanguageServiceFactory $languageServiceFactory,
        private MailerInterface $mailer,
        private IcsBuilder $icsBuilder,
    ) {}

    public function __invoke(RegistrationMail $message): void
    {
        $registration = $this->registrations->find($message->registration);
        if ($registration === null || $registration->email === '') {
            // anonymised in the meantime
            return;
        }
        $event = $this->connectionPool->getConnectionForTable('tx_fsevents_event')
            ->select(['*'], 'tx_fsevents_event', ['uid' => $registration->event])->fetchAssociative();
        if ($event === false) {
            return;
        }
        $site = $this->siteFinder->getSiteByIdentifier($registration->site);
        $language = $site->getLanguageById($registration->language);
        $event = $this->pageRepository->getLanguageOverlay('tx_fsevents_event', $event, new LanguageAspect($registration->language, $registration->language, LanguageAspect::OVERLAYS_ON)) ?? $event;

        $managePid = (int)$site->getSettings()->get('falkensund.events.managePid', 0);
        $manageUrl = $managePid > 0
            // The token travels in the fragment: it reaches neither access logs nor referrers.
            ? $this->urls->page($site, $language, $managePid) . '#' . $this->token->create($registration)
            : '';
        $languageService = $this->languageServiceFactory->createFromSiteLanguage($language);
        $label = static fn(string $key): string => $languageService->sL('fs_events.mail:' . $key);

        $email = $this->emailFactory->create()
            ->to(new Address($registration->email, trim($registration->firstName . ' ' . $registration->lastName)))
            ->subject(sprintf($label($message->type->value . '.subject'), $event['title']))
            ->setTemplate('EventRegistration')
            ->assignMultiple([
                'normalizedParams' => null,
                'languageKey' => $language->getLocale()->getLanguageCode(),
                'type' => $message->type->value,
                'headline' => sprintf($label($message->type->value . '.subject'), $event['title']),
                'greeting' => sprintf($label('greeting'), $registration->firstName, $registration->lastName),
                'text' => $label($message->type->value . '.text'),
                'action' => $label($message->type->value . '.action'),
                'actionUrl' => $manageUrl,
                'registration' => $registration,
                'seatsLabel' => $label('seats'),
                'timeLabel' => $label('time'),
                'event' => $event,
                'siteName' => $language->getWebsiteTitle(),
            ]);
        if (in_array($message->type, [RegistrationMailType::Confirmed, RegistrationMailType::Promoted], true)) {
            $email->attach($this->icsBuilder->build($event, $site->getIdentifier()), 'termin.ics', 'text/calendar');
        }
        $this->mailer->send($email);
    }
}
