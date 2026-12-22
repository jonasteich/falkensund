<?php

declare(strict_types=1);

namespace Falkensund\FsService\Backend;

use TYPO3\CMS\Backend\Module\ModuleAccessGateInterface;
use TYPO3\CMS\Backend\Module\ModuleAccessResult;
use TYPO3\CMS\Backend\Module\ModuleInterface;
use TYPO3\CMS\Core\Attribute\AsModuleAccessGate;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

/**
 * Whoever may edit outages sees the outage centre. No second checkbox that can be forgotten in a user group.
 */
#[AsModuleAccessGate(identifier: 'fs-outage-editor')]
final readonly class OutageEditorGate implements ModuleAccessGateInterface
{
    public function decide(ModuleInterface $module, BackendUserAuthentication $user): ModuleAccessResult
    {
        if ($module->getAccess() !== 'fs-outage-editor') {
            return ModuleAccessResult::Abstain;
        }
        return $user->check('tables_modify', 'tx_fsservice_outage') ? ModuleAccessResult::Granted : ModuleAccessResult::Denied;
    }
}
