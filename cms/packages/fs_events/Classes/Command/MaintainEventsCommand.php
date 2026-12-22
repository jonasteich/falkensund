<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Command;

use Falkensund\FsEvents\Maintenance\EventMaintenance;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('fs:events:maintain', 'Releases expired seats, fills waiting lists, sends reminders and cancellations, anonymises old registrations.')]
final class MaintainEventsCommand extends Command
{
    public function __construct(private readonly EventMaintenance $maintenance)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('retention-days', null, InputOption::VALUE_REQUIRED, 'Days after the event until personal data is removed', '90');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $days = filter_var($input->getOption('retention-days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($days === false) {
            $output->writeln('<error>--retention-days must be a positive number.</error>');
            return Command::INVALID;
        }
        $result = $this->maintenance->run($days);
        (new SymfonyStyle($input, $output))->table(array_keys($result), [array_values($result)]);
        return Command::SUCCESS;
    }
}
