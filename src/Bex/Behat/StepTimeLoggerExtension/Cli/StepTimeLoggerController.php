<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\Cli;

use Behat\Testwork\Cli\Controller;
use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Adds the --log-step-times option to the behat command
 */
final class StepTimeLoggerController implements Controller
{
    public function __construct(private readonly Config $config)
    {
    }

    public function configure(Command $command): void
    {
        $command->addOption('--log-step-times', null, InputOption::VALUE_NONE, 'Log step times');
    }

    public function execute(InputInterface $input, OutputInterface $output): ?int
    {
        if ($input->getOption('log-step-times')) {
            $this->config->enableLogging();
        }

        return null;
    }
}
