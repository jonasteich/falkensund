<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\RateLimiter\RateLimiterFactoryInterface;
use TYPO3\CMS\Core\Routing\SiteRouteResult;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Site\Set\SetRegistry;

/**
 * Serves "<language base>/_api/v1/*". Runs after site resolution and frontend authentication,
 * therefore site, language and frontend user are available without booting page rendering.
 */
final readonly class ApiDispatcher implements MiddlewareInterface
{
    private const PREFIX = '_api/v1/';
    private const MAX_BODY_BYTES = 65536;

    public function __construct(
        private ApiRouteRegistry $registry,
        private RateLimiterFactoryInterface $rateLimiterFactory,
        private Context $context,
        private SetRegistry $setRegistry,
        private LoggerInterface $logger,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $site = $request->getAttribute('site');
        $routing = $request->getAttribute('routing');
        if (!$site instanceof Site || !$routing instanceof SiteRouteResult) {
            return $handler->handle($request);
        }
        $tail = ltrim($routing->getTail(), '/');
        if (!str_starts_with($tail, self::PREFIX)) {
            return $handler->handle($request);
        }
        $language = $request->getAttribute('language');
        if (!$language instanceof SiteLanguage) {
            $language = $site->getDefaultLanguage();
        }
        $this->context->setAspect('language', LanguageAspectFactory::createFromSiteLanguage($language));

        try {
            return $this->dispatch($request, $site, $language, substr($tail, strlen(self::PREFIX)));
        } catch (ApiProblem $problem) {
            return $this->problemResponse($problem);
        } catch (\Throwable $exception) {
            $this->logger->error('API request failed', ['exception' => $exception, 'path' => $tail]);
            return $this->problemResponse(new ApiProblem(
                500,
                'internal',
                Environment::getContext()->isDevelopment() ? $exception->getMessage() : 'Internal error.'
            ));
        }
    }

    private function dispatch(ServerRequestInterface $request, Site $site, SiteLanguage $language, string $path): ResponseInterface
    {
        ['definition' => $definition, 'attributes' => $attributes] = $this->registry->match($request->getMethod(), $path);
        if ($definition['set'] !== '' && !in_array($definition['set'], array_column($this->setRegistry->getSets(...$site->getSets()), 'name'), true)) {
            throw ApiProblem::notFound('Unknown API endpoint.');
        }
        $rateHeaders = $this->enforceRateLimit($request, $definition);
        $result = $this->registry->call(
            $definition,
            new ApiRequest($request, $site, $language, $attributes, $this->decodeBody($request))
        );
        $response = $result instanceof ResponseInterface ? $result : new JsonResponse($result);
        if (!$response->hasHeader('Cache-Control')) {
            $isPublic = $definition['maxAge'] > 0 && $response->getStatusCode() === 200;
            $response = $response->withHeader('Cache-Control', $isPublic ? 'public, max-age=' . $definition['maxAge'] : 'private, no-store');
        }
        foreach ($rateHeaders as $name => $value) {
            $response = $response->withHeader($name, $value);
        }
        return $response;
    }

    /**
     * @param array{service: string, action: string, rateLimit: int, rateInterval: string} $definition
     * @return array<string, string>
     */
    private function enforceRateLimit(ServerRequestInterface $request, array $definition): array
    {
        if ($definition['rateLimit'] < 1) {
            return [];
        }
        $id = strtolower('fs-api-' . str_replace('\\', '-', $definition['service']) . '-' . $definition['action']);
        $limit = $this->rateLimiterFactory->createRequestBasedLimiter($request, [
            'id' => $id,
            'policy' => 'sliding_window',
            'limit' => $definition['rateLimit'],
            'interval' => $definition['rateInterval'],
        ])->consume();
        if (!$limit->isAccepted()) {
            $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());
            throw new ApiProblem(429, 'rate-limit', 'Too many requests.', headers: ['Retry-After' => (string)$retryAfter]);
        }
        return ['X-RateLimit-Remaining' => (string)$limit->getRemainingTokens()];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeBody(ServerRequestInterface $request): array
    {
        if (in_array($request->getMethod(), ['GET', 'HEAD', 'DELETE'], true)) {
            return [];
        }
        // Requiring JSON forces a CORS preflight for foreign origins, which plain HTML forms cannot trigger.
        if (!str_starts_with(strtolower($request->getHeaderLine('Content-Type')), 'application/json')) {
            throw new ApiProblem(415, 'unsupported-media-type', 'Content-Type application/json required.');
        }
        $raw = (string)$request->getBody();
        if (strlen($raw) > self::MAX_BODY_BYTES) {
            throw new ApiProblem(413, 'payload-too-large');
        }
        try {
            $body = json_decode($raw === '' ? '{}' : $raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiProblem(400, 'malformed-json', 'The request body is not valid JSON.');
        }
        if (!is_array($body)) {
            throw new ApiProblem(400, 'malformed-json', 'The request body must be a JSON object.');
        }
        return $body;
    }

    private function problemResponse(ApiProblem $problem): ResponseInterface
    {
        $response = new JsonResponse($problem->toArray(), $problem->status, $problem->headers);
        return $response
            ->withHeader('Content-Type', 'application/problem+json; charset=utf-8')
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
