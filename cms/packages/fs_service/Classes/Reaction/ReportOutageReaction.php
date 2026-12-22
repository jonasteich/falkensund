<?php

declare(strict_types=1);

namespace Falkensund\FsService\Reaction;

use Falkensund\FsService\Outage\OutageRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\StringUtility;
use TYPO3\CMS\Reactions\Model\ReactionInstruction;
use TYPO3\CMS\Reactions\Reaction\ReactionInterface;

/**
 * Upsert from the control room system. The core reaction "create record" would produce a new record for
 * every repeated delivery; here the external id decides.
 *
 * {"id": "LS-4711", "title": "…", "commodity": "power", "state": "reported", "startsAt": "2027-01-05T10:00:00+01:00", "expectedEnd": null, "districts": ["Altstadt"], "message": "…"}
 */
final readonly class ReportOutageReaction implements ReactionInterface
{
    public function __construct(
        private ConnectionPool $connectionPool,
        private OutageRepository $outages,
        private LockFactory $lockFactory,
    ) {}

    public static function getType(): string
    {
        return 'fs-report-outage';
    }

    public static function getDescription(): string
    {
        return 'fs_service.messages:reaction.outage';
    }

    public static function getIconIdentifier(): string
    {
        return 'fs-service-module';
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function react(ServerRequestInterface $request, array $payload, ReactionInstruction $reaction): ResponseInterface
    {
        $fields = $this->mapFields($payload);
        if (is_string($fields)) {
            return new JsonResponse(['success' => false, 'error' => $fields], 400);
        }
        $lock = $this->lockFactory->createLocker('fs-outage-' . hash('xxh3', (string)$fields['external_id']));
        $lock->acquire();
        try {
            $existing = $this->connectionPool->getConnectionForTable(OutageRepository::TABLE)->select(
                ['uid', 'pid'],
                OutageRepository::TABLE,
                ['external_id' => $fields['external_id'], 'deleted' => 0, 'sys_language_uid' => 0]
            )->fetchAssociative();
            $id = $existing === false ? StringUtility::getUniqueId('NEW') : (int)$existing['uid'];
            if ($existing === false) {
                $fields['pid'] = (int)($reaction->toArray()['storage_pid'] ?? 0);
            }
            $storage = (int)($existing === false ? $fields['pid'] : $existing['pid']);
            $data = [OutageRepository::TABLE => [$id => $fields]];
            $message = is_string($payload['message'] ?? null) ? trim($payload['message']) : '';
            if ($message !== '') {
                $updateId = StringUtility::getUniqueId('NEW');
                $data['tx_fsservice_outage_update'][$updateId] = [
                    'pid' => $storage,
                    'happened_at' => time(),
                    'message' => $message,
                ];
                $data[OutageRepository::TABLE][$id]['updates'] = implode(',', [...(is_int($id) ? $this->outages->findUpdateIds($id) : []), $updateId]);
            }
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start($data, [], $this->user());
            $dataHandler->process_datamap();
        } finally {
            $lock->release();
        }
        if ($dataHandler->errorLog !== []) {
            // Details stay in the TYPO3 log. The sender only learns that the user of the reaction lacks permission.
            return new JsonResponse(['success' => false, 'error' => 'Record could not be saved.'], 403);
        }
        $uid = is_int($id) ? $id : (int)$dataHandler->substNEWwithIDs[$id];
        return new JsonResponse(['success' => true, 'id' => $uid], is_int($id) ? 200 : 201);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, int|string>|string error message for the sender
     */
    private function mapFields(array $payload): array|string
    {
        foreach (['id', 'title', 'commodity', 'state', 'startsAt'] as $required) {
            if (!is_string($payload[$required] ?? null) || trim($payload[$required]) === '') {
                return 'Field "' . $required . '" is required.';
            }
        }
        if (!in_array($payload['commodity'], OutageRepository::COMMODITIES, true)) {
            return 'Unknown commodity.';
        }
        if (!in_array($payload['state'], ['reported', 'working', 'resolved'], true)) {
            return 'Unknown state.';
        }
        $startsAt = strtotime($payload['startsAt']);
        $expectedEnd = is_string($payload['expectedEnd'] ?? null) ? strtotime($payload['expectedEnd']) : 0;
        if ($startsAt === false || $expectedEnd === false) {
            return 'Dates must be ISO 8601.';
        }
        $districts = array_filter((array)($payload['districts'] ?? []), is_string(...));
        return [
            'external_id' => mb_substr(trim($payload['id']), 0, 64),
            'title' => trim($payload['title']),
            'commodity' => $payload['commodity'],
            'state' => $payload['state'],
            'kind' => ($payload['planned'] ?? false) === true ? 'planned' : 'incident',
            'starts_at' => $startsAt,
            'expected_end' => $expectedEnd,
            'districts' => implode("\n", $districts),
        ];
    }

    private function user(): BackendUserAuthentication
    {
        $user = $GLOBALS['BE_USER'];
        assert($user instanceof BackendUserAuthentication);
        return $user;
    }
}
