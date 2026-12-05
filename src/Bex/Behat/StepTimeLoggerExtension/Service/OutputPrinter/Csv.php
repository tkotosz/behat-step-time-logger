<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter;

use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\Config;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;

class Csv implements OutputPrinterInterface
{
    // Time and process id: parallel Behat processes finishing in the same second write separate files
    public const FILE_NAME_PATTERN = 'step-times-%s-%s.csv';

    private string $outputDirectory = '';

    public function __construct(
        private readonly OutputInterface $output,
        private readonly Filesystem $filesystem,
    ) {
    }

    public function configure(Config $config): void
    {
        $this->outputDirectory = $config->getOutputDirectory();
    }

    public function printLogs(array $stepStatistics): void
    {
        $filePath = $this->getFilePath();
        $this->filesystem->dumpFile($filePath, '');
        $file = fopen($filePath, 'w');

        if ($file === false) {
            throw new \InvalidArgumentException(sprintf('Cannot open %s for writing', $filePath));
        }

        // New columns go after the original ones, so tools reading the columns by position keep working
        fputcsv($file, [
            'Average execution Time',
            'Called count',
            'Total Cost',
            'Step name',
            'Max execution time',
            'Standard deviation',
            'Slowest at',
        ], ',', '"', '');

        foreach ($stepStatistics as $step) {
            fputcsv($file, [
                Seconds::format($step->averageExecutionTime),
                $step->calledCount,
                Seconds::format($step->totalCost),
                $step->stepName,
                Seconds::format($step->maxExecutionTime),
                Seconds::format($step->standardDeviation),
                $step->slowestAt,
            ], ',', '"', '');
        }

        fclose($file);

        $this->output->writeln('Step time log has been saved. Open at ' . $filePath);
    }

    private function getFilePath(): string
    {
        $fileName = sprintf(self::FILE_NAME_PATTERN, time(), getmypid());
        $path = rtrim($this->outputDirectory, DIRECTORY_SEPARATOR);

        return $path === '' ? $fileName : $path . DIRECTORY_SEPARATOR . $fileName;
    }
}
