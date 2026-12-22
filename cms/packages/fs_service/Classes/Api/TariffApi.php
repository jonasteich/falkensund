<?php

declare(strict_types=1);

namespace Falkensund\FsService\Api;

use Falkensund\FsCore\Api\ApiProblem;
use Falkensund\FsCore\Api\ApiRequest;
use Falkensund\FsCore\Api\ApiRoute;
use Falkensund\FsService\Tariff\Tariff;
use Falkensund\FsService\Tariff\TariffRepository;
use TYPO3\CMS\Core\Context\Context;

final readonly class TariffApi
{
    private const MAX_CONSUMPTION = 1_000_000;

    public function __construct(
        private TariffRepository $tariffs,
        private Context $context,
    ) {}

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('tariffs/quote', set: 'falkensund/service', rateLimit: 120)]
    public function quote(ApiRequest $request): array
    {
        $commodity = $request->query('commodity');
        $consumption = filter_var($request->query('consumption'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_CONSUMPTION]]);
        $zip = $request->query('zip');
        $errors = [];
        if (!in_array($commodity, ['power', 'gas', 'heat', 'water'], true)) {
            $errors['commodity'] = ['invalid'];
        }
        if ($consumption === false) {
            $errors['consumption'] = ['range'];
        }
        if (preg_match('/^\d{5}$/', $zip) !== 1) {
            $errors['zip'] = ['invalid'];
        }
        if ($errors !== []) {
            throw ApiProblem::validation($errors);
        }
        $settings = $request->site->getSettings();
        $served = array_map(trim(...), explode(',', (string)$settings->get('falkensund.service.zipCodes', '')));
        if (!in_array($zip, $served, true)) {
            return ['available' => false, 'offers' => []];
        }

        $day = $this->context->getPropertyFromAspect('date', 'full');
        assert($day instanceof \DateTimeInterface);
        $offers = [];
        foreach ($this->tariffs->findValid($commodity, $day, (int)$consumption, (int)$settings->get('falkensund.service.storagePid', 0)) as $row) {
            $tariff = Tariff::fromRow($row);
            $offers[] = [
                'id' => (int)$row['uid'],
                'name' => $row['name'],
                'description' => (string)$row['description'],
                'features' => array_values(array_filter(array_map(trim(...), explode("\n", (string)$row['features'])))),
                'green' => (bool)$row['green'],
                'contractMonths' => (int)$row['contract_months'],
                'basePriceCents' => $tariff->basePriceCents,
                'unitPriceCentiCents' => $tariff->unitPriceCentiCents,
                'yearlyCents' => $tariff->yearlyCents((int)$consumption),
                'monthlyCents' => $tariff->monthlyCents((int)$consumption),
                'validUntil' => $row['valid_until'] ?: null,
            ];
        }
        usort($offers, static fn(array $a, array $b): int => $a['yearlyCents'] <=> $b['yearlyCents']);
        return ['available' => true, 'consumption' => $consumption, 'offers' => $offers];
    }
}
