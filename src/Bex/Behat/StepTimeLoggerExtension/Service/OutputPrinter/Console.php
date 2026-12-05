<?php

namespace Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter;

use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\Config;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Output\ConsoleOutput;

class Console implements OutputPrinterInterface
{
    /**
     * @var ConsoleOutput
     */
    private $output;

    /**
     * @param ConsoleOutput $output
     */
    public function __construct(ConsoleOutput $output)
    {
        $this->output = $output;
    }

    /**
     * @param Config $config
     */
    public function configure(Config $config)
    {
        // no configuration required
    }

    /**
     * @param \Generator $avgTimes
     *
     * @return void
     */
    public function printLogs(\Generator $avgTimes)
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
        $totalTime = 0;
        foreach ($avgTimes as $stepName => $info) {
            $table->addRow([
                Seconds::format($info['avg_execution_time']),
                $info['total_executions'],
                Seconds::format($info['total_cost']),
                $stepName,
                Seconds::format($info['max_execution_time']),
                Seconds::format($info['standard_deviation']),
                $info['slowest_at'],
            ]);
            $totalExecutions += $info['total_executions'];
            $totalTime += $info['total_cost'];
        }

        // Last row: all step executions and the total time spent in steps
        $table->addRow(new TableSeparator());
        $table->addRow(['', $totalExecutions, Seconds::format($totalTime), 'Total', '', '', '']);

        $table->render();
    }
}
