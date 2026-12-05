<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter;

use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\Config;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Output\OutputInterface;

class Console implements OutputPrinterInterface
{
    public function __construct(private readonly OutputInterface $output)
    {
    }

    public function configure(Config $config): void
    {
    }

    public function printLogs(array $stepStatistics): void
    {
        $table = new Table($this->output);
        // New columns go after the original ones, in the same order as in the csv file
        $table->setHeaders([
            'Average execution Time',
            'Called count',
            'Total Cost',
            'Step name',
            'Max execution time',
            'Standard deviation',
            'Slowest at',
        ]);

        $totalExecutions = 0;
        $totalTime = 0.0;
        foreach ($stepStatistics as $step) {
            $table->addRow([
                Seconds::format($step->averageExecutionTime),
                $step->calledCount,
                Seconds::format($step->totalCost),
                $step->stepName,
                Seconds::format($step->maxExecutionTime),
                Seconds::format($step->standardDeviation),
                $step->slowestAt,
            ]);
            $totalExecutions += $step->calledCount;
            $totalTime += $step->totalCost;
        }

        // Last row: all step executions and the total time spent in steps
        $table->addRow(new TableSeparator());
        $table->addRow(['', $totalExecutions, Seconds::format($totalTime), 'Total', '', '', '']);

        $table->render();
    }
}
