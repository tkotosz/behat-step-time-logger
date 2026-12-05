<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter;

use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\Config;

interface OutputPrinterInterface
{
    public const SERVICE_ID_PREFIX = 'bex.step_time_logger_extension.output_printer';

    public function configure(Config $config): void;

    /**
     * @param \Generator $avgTimes the statistics of each step, see StepTimeLogger::executionInformationGenerator()
     */
    public function printLogs(\Generator $avgTimes): void;
}
