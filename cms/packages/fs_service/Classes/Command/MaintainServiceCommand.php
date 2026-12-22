<?php

declare(strict_types=1);

namespace Falkensund\FsService\Command;

use Falkensund\FsService\Newsletter\NewsletterService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('fs:service:maintain', 'Deletes newsletter addresses that were never confirmed or have unsubscribed.')]
final class MaintainServiceCommand extends Command
{
    public function __construct(private readonly NewsletterService $newsletter)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(sprintf('%d newsletter addresses deleted.', $this->newsletter->purge()));
        return Command::SUCCESS;
    }
}
