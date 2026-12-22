<?php

declare(strict_types=1);

namespace Falkensund\FsService\Api;

use Falkensund\FsCore\Api\ApiProblem;
use Falkensund\FsCore\Api\ApiRequest;
use Falkensund\FsCore\Api\ApiRoute;
use Falkensund\FsService\Newsletter\NewsletterService;
use Falkensund\FsService\Newsletter\Subscription;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class NewsletterApi
{
    private const TOKEN = ['token' => '[1-9]\d{0,9}-[0-9a-f]{64}'];

    public function __construct(private NewsletterService $newsletter) {}

    #[ApiRoute('newsletter', set: 'falkensund/service', methods: ['POST'], rateLimit: 5)]
    public function subscribe(ApiRequest $request): ResponseInterface
    {
        $email = $request->input('email');
        $topics = array_values(array_unique(array_filter((array)($request->body['topics'] ?? []), is_string(...))));
        $errors = [];
        if (strlen($email) > 180 || !GeneralUtility::validEmail($email)) {
            $errors['email'] = ['invalid'];
        }
        if ($topics === [] || array_diff($topics, NewsletterService::TOPICS) !== []) {
            $errors['topics'] = ['choose-one'];
        }
        if (!$request->flag('privacyAccepted')) {
            $errors['privacyAccepted'] = ['required'];
        }
        if ($errors !== []) {
            throw ApiProblem::validation($errors);
        }
        $this->newsletter->subscribe($email, $topics, $request->site->getIdentifier(), $request->language->getLanguageId());
        // Always the same answer, whether the address is new, waiting or already subscribed.
        return new JsonResponse(['status' => 'check-mail'], 202);
    }

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('newsletter/{token}', set: 'falkensund/service', requirements: self::TOKEN, rateLimit: 60)]
    public function show(ApiRequest $request): array
    {
        return $this->present($this->newsletter->resolve($request->attributes['token'], $request->site->getIdentifier()));
    }

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('newsletter/{token}/confirm', set: 'falkensund/service', methods: ['POST'], requirements: self::TOKEN, rateLimit: 20)]
    public function confirm(ApiRequest $request): array
    {
        return $this->present($this->newsletter->confirm($request->attributes['token'], $request->site->getIdentifier()));
    }

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('newsletter/{token}/unsubscribe', set: 'falkensund/service', methods: ['POST'], requirements: self::TOKEN, rateLimit: 20)]
    public function unsubscribe(ApiRequest $request): array
    {
        return $this->present($this->newsletter->unsubscribe($request->attributes['token'], $request->site->getIdentifier()));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Subscription $subscription): array
    {
        return ['status' => $subscription->status, 'topics' => $subscription->topics];
    }
}
