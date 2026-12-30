<?php

declare(strict_types=1);

namespace Marktic\Newsletter\Newsletters\Console;

use ByTIC\Console\Command;
use Marktic\Newsletter\Newsletters\Actions\Sending\SendPendingNewsletters;
use Symfony\Component\Console\Input\InputOption;

class SendNewslettersCommand extends Command
{
    public const NAME = 'newsletter:send';

    protected function configure(): void
    {
        parent::configure();
        $this->setName(self::NAME);
        $this->setDescription('Sends the next batch of the newsletters that are being sent');
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'The maximum number of items, instead of the configured one');
    }

    protected function handle(): int
    {
        $limit = $this->input->getOption('limit');
        $action = SendPendingNewsletters::make()->withLimit($limit === null ? null : (int)$limit);

        $this->output->writeln($action->execute() . ' newsletter items sent');
        foreach ($action->getErrors() as $error) {
            $this->output->writeln($error);
        }

        return 0;
    }
}
