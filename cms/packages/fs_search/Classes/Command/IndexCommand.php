<?php

declare(strict_types=1);

namespace Falkensund\FsSearch\Command;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Index\IndexService;
use ApacheSolrForTypo3\Solr\Domain\Index\Queue\QueueInitializationService;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use ApacheSolrForTypo3\Solr\IndexQueue\Queue;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * EXT:solr only ships scheduler tasks. This command works for cron, deployments and the scheduler alike.
 */
#[AsCommand('fs:search:index', 'Works off the index queue of all sites; --rebuild empties index and queue first.')]
final class IndexCommand extends Command
{
    public function __construct(
        private readonly SiteRepository $sites,
        private readonly ConnectionManager $connections,
        private readonly QueueInitializationService $initialization,
        private readonly Queue $queue,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('rebuild', null, InputOption::VALUE_NONE, 'Delete the documents of all sites and queue everything again')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Queue items per site and run', '500');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($limit === false) {
            $output->writeln('<error>--limit must be a positive number.</error>');
            return Command::INVALID;
        }
        Bootstrap::initializeBackendAuthentication();
        $rows = [];
        $failed = false;
        foreach ($this->sites->getAvailableSites() as $site) {
            if ($input->getOption('rebuild')) {
                foreach ($this->connections->getConnectionsBySite($site) as $connection) {
                    $connection->getWriteService()->deleteByQuery('siteHash:"' . $site->getSiteHash() . '"');
                }
                $this->initialization->initializeBySiteAndIndexConfiguration($site);
            }
            $done = GeneralUtility::makeInstance(IndexService::class, $site)->indexItems($limit);
            foreach ($this->connections->getConnectionsBySite($site) as $connection) {
                $connection->getWriteService()->commit(false);
            }
            $statistic = $this->queue->getStatisticsBySite($site);
            $rows[] = [$site->getDomain(), $statistic->getSuccessCount(), $statistic->getPendingCount(), $statistic->getFailedCount()];
            $failed = $failed || !$done;
        }
        (new SymfonyStyle($input, $output))->table(['Site', 'Indexed', 'Pending', 'Failed'], $rows);
        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
