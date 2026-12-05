<?php

namespace Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter;

use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\Config;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Filesystem\Filesystem;

class Csv implements OutputPrinterInterface
{
    // Time and process id: parallel Behat processes finishing in the same second write separate files
    const FILE_NAME_PATTERN = 'step-times-%s-%s.csv';

    /**
     * @var string
     */
    private $outputDirectory;

    /**
     * @var ConsoleOutput
     */
    private $output;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @param ConsoleOutput $output
     */
    public function __construct(ConsoleOutput $output, Filesystem $filesystem)
    {
        $this->output = $output;
        $this->filesystem = $filesystem;
    }

    /**
     * @param Config $config
     */
    public function configure(Config $config)
    {
        $this->outputDirectory = $config->getOutputDirectory();
    }

    /**
     * @param \Generator $avgTimes
     *
     * @return void
     */
    public function printLogs(\Generator $avgTimes)
    {
        $filePath = $this->getFilePath();
        $this->filesystem->dumpFile($filePath, '');
        $file = fopen($filePath, 'w');

        if ($file === false) {
            throw new \InvalidArgumentException(sprintf('Cannot open %s for writting', $filePath));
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

        foreach ($avgTimes as $stepName => $info) {
            fputcsv($file, [
                Seconds::format($info['avg_execution_time']),
                $info['total_executions'],
                Seconds::format($info['total_cost']),
                $stepName,
                Seconds::format($info['max_execution_time']),
                Seconds::format($info['standard_deviation']),
                $info['slowest_at'],
            ], ',', '"', '');
        }

        fclose($file);

        $this->output->writeln('Step time log has been saved. Open at ' . $filePath);
    }

    /**
     * @return string
     */
    private function getFilePath()
    {
        $fileName = sprintf(self::FILE_NAME_PATTERN, time(), getmypid());
        $path = rtrim($this->outputDirectory, DIRECTORY_SEPARATOR);
        return empty($path) ? $fileName : $path . DIRECTORY_SEPARATOR . $fileName;
    }


}
