<?php

declare(strict_types=1);

namespace Falkensund\FsService\Newsletter;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Falkensund\FsCore\Api\ApiProblem;
use Symfony\Component\Messenger\MessageBusInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Crypto\HashAlgo;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Crypto\Random;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Double opt-in. One row per address and website, guaranteed by a unique index.
 */
final readonly class NewsletterService
{
    public const TABLE = 'tx_fsservice_subscription';
    public const TOPICS = ['magazine', 'construction', 'events', 'energy-saving'];
    private const CONFIRMATION_TTL = 604800;

    public function __construct(
        private ConnectionPool $connectionPool,
        private MessageBusInterface $bus,
        private HashService $hashService,
        private Random $random,
        private Context $context,
    ) {}

    /**
     * @param list<string> $topics
     */
    public function subscribe(string $email, array $topics, string $site, int $language): void
    {
        $email = mb_strtolower($email);
        $values = [
            'status' => 'pending',
            'topics' => implode(',', $topics),
            'language' => $language,
            'expires_at' => $this->now() + self::CONFIRMATION_TTL,
            'nonce' => $this->random->generateRandomHexString(32),
            'tstamp' => $this->now(),
        ];
        try {
            $this->connection()->insert(self::TABLE, $values + ['email' => $email, 'site' => $site, 'crdate' => $this->now(), 'pid' => 0]);
            $uid = (int)$this->connection()->lastInsertId();
        } catch (UniqueConstraintViolationException) {
            $existing = $this->connection()->select(['*'], self::TABLE, ['email' => $email, 'site' => $site])->fetchAssociative();
            if ($existing === false) {
                return;
            }
            $uid = (int)$existing['uid'];
            if ($existing['status'] === 'active') {
                // A stranger must not be able to change somebody's topics.
                $this->bus->dispatch(new NewsletterMail($uid, 'active'));
                return;
            }
            $this->connection()->update(self::TABLE, $values, ['uid' => $uid]);
        }
        $this->bus->dispatch(new NewsletterMail($uid, 'confirm'));
    }

    public function confirm(string $token, string $site): Subscription
    {
        $subscription = $this->resolve($token, $site);
        if ($subscription->status === 'active') {
            return $subscription;
        }
        if ($subscription->status !== 'pending' || $subscription->expiresAt <= $this->now()) {
            throw new ApiProblem(409, 'link-expired');
        }
        $this->connection()->update(
            self::TABLE,
            ['status' => 'active', 'confirmed_at' => $this->now(), 'expires_at' => 0, 'tstamp' => $this->now()],
            ['uid' => $subscription->uid]
        );
        return $this->resolve($token, $site);
    }

    public function unsubscribe(string $token, string $site): Subscription
    {
        $subscription = $this->resolve($token, $site);
        $this->connection()->update(self::TABLE, ['status' => 'unsubscribed', 'tstamp' => $this->now()], ['uid' => $subscription->uid]);
        return $this->resolve($token, $site);
    }

    public function resolve(string $token, string $site): Subscription
    {
        $uid = preg_match('/^([1-9]\d{0,9})-[0-9a-f]{64}$/', $token, $matches) === 1 ? (int)$matches[1] : 0;
        $subscription = $this->find($uid);
        if ($subscription === null || $subscription->site !== $site || !hash_equals($this->createToken($subscription), $token)) {
            throw ApiProblem::notFound('Unknown subscription.');
        }
        return $subscription;
    }

    public function find(int $uid): ?Subscription
    {
        $row = $uid > 0 ? $this->connection()->select(['*'], self::TABLE, ['uid' => $uid])->fetchAssociative() : false;
        return $row === false ? null : Subscription::fromRow($row);
    }

    /**
     * The nonce changes with every new sign-up, which invalidates older links.
     */
    public function createToken(Subscription $subscription): string
    {
        return $subscription->uid . '-' . $this->hashService->hmac($subscription->uid . '|' . $subscription->nonce, self::class, HashAlgo::SHA3_256);
    }

    /**
     * Addresses without confirmation and addresses which left are deleted, not just marked.
     */
    public function purge(): int
    {
        return (int)$this->connection()->executeStatement(
            'DELETE FROM ' . self::TABLE . " WHERE (status = 'pending' AND expires_at <= ?) OR (status = 'unsubscribed' AND tstamp <= ?)",
            [$this->now(), $this->now() - 30 * 86400],
            [Connection::PARAM_INT, Connection::PARAM_INT]
        );
    }

    private function connection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(self::TABLE);
    }

    private function now(): int
    {
        return (int)$this->context->getPropertyFromAspect('date', 'timestamp');
    }
}
