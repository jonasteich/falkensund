<?php

declare(strict_types=1);

namespace Falkensund\FsService\Api;

use Falkensund\FsCore\Api\ApiProblem;
use Falkensund\FsCore\Api\ApiRequest;
use Falkensund\FsCore\Api\ApiRoute;
use Falkensund\FsService\Outage\OutageRepository;

final readonly class OutageApi
{
    private const RESOLVED_VISIBLE_FOR = 86400;

    public function __construct(private OutageRepository $outages) {}

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('outages', set: 'falkensund/service', maxAge: 30)]
    public function list(ApiRequest $request): array
    {
        $commodity = $request->query('commodity');
        if ($commodity !== '' && !in_array($commodity, OutageRepository::COMMODITIES, true)) {
            throw new ApiProblem(400, 'unknown-commodity');
        }
        $present = fn(array $rows): array => array_map($this->outages->present(...), $rows);
        return [
            'generatedAt' => date(DATE_ATOM),
            'current' => $present($this->outages->findCurrent($commodity)),
            'planned' => $present($this->outages->findPlanned($commodity)),
            'resolved' => $present($this->outages->findResolvedSince(time() - self::RESOLVED_VISIBLE_FOR, $commodity)),
        ];
    }
}
