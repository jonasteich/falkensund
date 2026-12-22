<?php

declare(strict_types=1);

namespace Falkensund\FsDemo\Command;

use Falkensund\FsDemo\Seed\AccountSeeder;
use Falkensund\FsDemo\Seed\Fixtures;
use Falkensund\FsDemo\Seed\PageTreeSeeder;
use Falkensund\FsDemo\Seed\RecordWriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;

#[AsCommand('fs:demo:seed', 'Replaces the content of both demo sites (development context only)')]
final class SeedCommand extends Command
{
    /** System tables that belong to the demo. Backend users are handled in reset(). */
    private const RESET = ['pages', 'tt_content', 'sys_file_reference', 'sys_category', 'sys_category_record_mm', 'sys_refindex', 'sys_history', 'sys_log', 'sys_redirect', 'sys_workspace', 'sys_filemounts', 'sys_reaction', 'sys_webhook', 'be_groups', 'be_dashboards', 'fe_groups', 'fe_users', 'fe_sessions', 'tx_scheduler_task', 'sys_messenger_messages'];

    public function __construct(
        private readonly Fixtures $fixtures,
        private readonly RecordWriter $writer,
        private readonly PageTreeSeeder $pages,
        private readonly AccountSeeder $accounts,
        private readonly ConnectionPool $connectionPool,
        private readonly CacheManager $cacheManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('reset', null, InputOption::VALUE_NONE, 'Confirms that all pages, content and demo accounts are deleted first');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (!Environment::getContext()->isDevelopment()) {
            $io->error('Demo content is only available in the Development context.');
            return Command::FAILURE;
        }
        if (!$input->getOption('reset')) {
            $io->warning('This deletes all pages, content and demo accounts. Run again with --reset.');
            return Command::INVALID;
        }
        Bootstrap::initializeBackendAuthentication();
        $this->reset();

        foreach ($this->fixtures->load('records.yaml')['sys_category'] as $uid => $category) {
            $this->writer->create('sys_category', $category, 0, 'stadtwerke', (int)$uid);
        }
        $io->writeln('Categories');
        // Records that pages refer to need their storage folder, folders are part of the tree: pages first.
        $this->pages->seed(array_values($this->fixtures->load('stadtwerke.yaml')), 0, 'stadtwerke');
        $io->writeln('Stadtwerke');
        $this->pages->seed(array_values($this->fixtures->load('baeder.yaml')), 0, 'baeder');
        $io->writeln('Bäder');
        $this->accounts->seed();
        $io->writeln('Accounts');
        foreach ($this->fixtures->load('records.yaml') as $table => $records) {
            if ($table === 'sys_category') {
                continue;
            }
            foreach ($records as $uid => $record) {
                $this->writer->create((string)$table, $record, (int)$record['pid'], $record['pid'] >= 500 ? 'baeder' : 'stadtwerke', (int)$uid);
            }
            $io->writeln((string)$table);
        }
        foreach ($this->fixtures->load('system.yaml') as $table => $records) {
            foreach ($records as $uid => $record) {
                if (in_array($table, ['sys_reaction', 'sys_webhook'], true)) {
                    $record['secret'] = $this->fixtures->secret($table === 'sys_webhook' ? 'NUXT_OUTAGE_WEBHOOK_SECRET' : 'FS_REACTION_SECRET');
                }
                $this->writer->create((string)$table, $record, 0, 'stadtwerke', (int)$uid);
            }
            $io->writeln((string)$table);
        }
        $this->cacheManager->flushCaches();
        $io->success('Demo content created.');
        return Command::SUCCESS;
    }

    private function reset(): void
    {
        $connection = $this->connectionPool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
        $existing = $connection->createSchemaManager()->listTableNames();
        $own = array_filter($existing, static fn(string $table): bool => preg_match('/^tx_fs(sitepackage|events|service)_/', $table) === 1);
        foreach ([...array_intersect(self::RESET, $existing), ...$own] as $table) {
            $connection->truncate($table);
            // Fixtures use fixed uids below 1000. Translations and children get the numbers above.
            $connection->executeStatement('ALTER TABLE ' . $connection->quoteIdentifier($table) . ' AUTO_INCREMENT = 1000');
        }
        // uid 1 is the command line user this command runs with.
        $connection->executeStatement('DELETE FROM be_users WHERE uid > 1');
    }
}
