<?php

declare(strict_types=1);

namespace Falkensund\FsDemo\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Tests need "what happens if this editor saves that": runs the DataHandler with the real permissions of a demo account.
 */
#[AsCommand('fs:demo:edit', 'Saves as a demo editor, for tests (development context only)')]
final class EditCommand extends Command
{
    public function __construct(private readonly LanguageServiceFactory $languageServiceFactory)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('username', InputArgument::REQUIRED)
            ->addArgument('workspace', InputArgument::REQUIRED)
            ->addArgument('json', InputArgument::REQUIRED, '{"data": {…}, "cmd": {…}} as expected by the DataHandler');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!Environment::getContext()->isDevelopment()) {
            return Command::FAILURE;
        }
        $user = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $user->setBeUserByName((string)$input->getArgument('username'));
        if (($user->user['uid'] ?? 0) === 0) {
            $output->writeln('<error>Unknown account.</error>');
            return Command::INVALID;
        }
        $user->fetchGroupData();
        $GLOBALS['BE_USER'] = $user;
        $GLOBALS['LANG'] = $this->languageServiceFactory->create('en');
        $workspace = (int)$input->getArgument('workspace');
        if ($user->checkWorkspace($workspace) === false) {
            $output->writeln(json_encode(['workspace' => 'denied'], JSON_THROW_ON_ERROR));
            return Command::SUCCESS;
        }
        $user->setTemporaryWorkspace($workspace);
        $instructions = json_decode((string)$input->getArgument('json'), true, 32, JSON_THROW_ON_ERROR);
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($instructions['data'] ?? [], $instructions['cmd'] ?? [], $user);
        $dataHandler->process_datamap();
        $dataHandler->process_cmdmap();
        $output->writeln(json_encode(['errors' => $dataHandler->errorLog, 'ids' => $dataHandler->substNEWwithIDs, 'copies' => $dataHandler->copyMappingArray_merged], JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT));
        return Command::SUCCESS;
    }
}
