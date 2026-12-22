<?php

declare(strict_types=1);

namespace Falkensund\FsService\Dashboard;

use Falkensund\FsService\Outage\OutageRepository;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

/**
 * Configurable per user: every dashboard can hold several copies, for example one per utility.
 */
final readonly class OutageWidget implements WidgetRendererInterface
{
    public function __construct(
        private OutageRepository $outages,
        private BackendViewFactory $backendViewFactory,
    ) {}

    public function getSettingsDefinitions(): array
    {
        $options = ['' => 'fs_service.messages:widget.outages.commodity.all'];
        foreach (OutageRepository::COMMODITIES as $commodity) {
            $options[$commodity] = 'fs_service.messages:commodity.' . $commodity;
        }
        return [
            new SettingDefinition(
                key: 'commodity',
                type: 'string',
                default: '',
                label: 'fs_service.messages:widget.outages.commodity',
                enum: $options,
            ),
        ];
    }

    public function renderWidget(WidgetContext $context): WidgetResult
    {
        $commodity = (string)$context->settings->get('commodity');
        $view = $this->backendViewFactory->create($context->request, ['falkensund/fs-service']);
        $view->assign('outages', $this->outages->findCurrent($commodity));
        return new WidgetResult(content: $view->render('Widget/Outages'), refreshable: true);
    }
}
