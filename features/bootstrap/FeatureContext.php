<?php

declare(strict_types=1);

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Runs Behat with this extension on a small test project and checks its output.
 *
 * Each scenario gets a fresh project in a temporary folder: the steps write its feature, context and
 * configuration (behat.php), then run this repository's Behat on it.
 */
class FeatureContext implements Context
{
    private const TABLE_HEADER = '| Average execution Time | Called count | Total Cost | Step name';
    private const CSV_SAVED_MESSAGE = 'Step time log has been saved. Open at';

    private Filesystem $filesystem;

    private string $workingDirectory;

    private ?Process $behatProcess = null;

    public function __construct()
    {
        $this->filesystem = new Filesystem();
    }

    #[BeforeScenario]
    public function createWorkingDirectory(): void
    {
        $this->workingDirectory = sys_get_temp_dir() . '/behat-step-time-logger-test-' . bin2hex(random_bytes(6));
        $this->filesystem->mkdir($this->workingDirectory . '/features/bootstrap');
        $this->behatProcess = null;
    }

    #[AfterScenario]
    public function removeWorkingDirectory(): void
    {
        $this->filesystem->remove($this->workingDirectory);
    }

    #[Given('I have the configuration:')]
    public function iHaveTheConfiguration(PyStringNode $config): void
    {
        $this->filesystem->dumpFile($this->workingDirectory . '/behat.php', $config->getRaw());
    }

    #[Given('I have the feature:')]
    public function iHaveTheFeature(PyStringNode $content): void
    {
        $this->filesystem->dumpFile($this->workingDirectory . '/features/feature.feature', $content->getRaw());
    }

    #[Given('I have the feature :path:')]
    public function iHaveTheFeatureAt(string $path, PyStringNode $content): void
    {
        $this->filesystem->dumpFile($this->workingDirectory . '/' . $path, $content->getRaw());
    }

    #[Given('I have the context:')]
    public function iHaveTheContext(PyStringNode $definition): void
    {
        $this->filesystem->dumpFile(
            $this->workingDirectory . '/features/bootstrap/FeatureContext.php',
            $definition->getRaw()
        );
    }

    #[When('I run Behat')]
    public function iRunBehat(): void
    {
        $this->runBehat([]);
    }

    #[When('I run Behat with :parameters parameter')]
    public function iRunBehatWithParameter(string $parameters): void
    {
        $this->runBehat(explode(' ', $parameters));
    }

    #[Then('I should see the message :message')]
    public function iShouldSeeTheMessage(string $message): void
    {
        $message = $this->substituteParameters($message);

        if (mb_strpos($this->getBehatOutput(), $message) === false) {
            throw new RuntimeException(sprintf(
                "Behat output did not contain the message \"%s\".\nOutput:\n%s",
                $message,
                $this->getBehatOutput()
            ));
        }
    }

    #[Then('I should see the step times on the console')]
    public function iShouldSeeTheStepTimesOnTheConsole(): void
    {
        $this->iShouldSeeTheMessage(self::TABLE_HEADER);
    }

    #[Then('I should see the step times on the console once')]
    public function iShouldSeeTheStepTimesOnTheConsoleOnce(): void
    {
        $count = mb_substr_count($this->getBehatOutput(), self::TABLE_HEADER);

        if ($count !== 1) {
            throw new RuntimeException(sprintf(
                "Expected the step times table once, found it %d times.\nOutput:\n%s",
                $count,
                $this->getBehatOutput()
            ));
        }
    }

    #[Then('I should not see the step times on the console')]
    public function iShouldNotSeeTheStepTimesOnTheConsole(): void
    {
        if (mb_strpos($this->getBehatOutput(), self::TABLE_HEADER) !== false) {
            throw new RuntimeException("Behat output contained the step times table.\nOutput:\n" . $this->getBehatOutput());
        }
    }

    #[Then('Behat should fail')]
    public function behatShouldFail(): void
    {
        if ($this->getBehatProcess()->getExitCode() === 0) {
            throw new RuntimeException("Behat passed, but it should have failed.\nOutput:\n" . $this->getBehatOutput());
        }
    }

    #[Then('the console should show the step :step')]
    public function theConsoleShouldShowTheStep(string $step): void
    {
        $this->iShouldSeeTheMessage('| ' . $step . ' ');
    }

    #[Then('the console should show a total of :count step executions taking at least :seconds seconds')]
    public function theConsoleShouldShowATotal(string $count, string $seconds): void
    {
        $pattern = '/^\|\s*\|\s*(\d+)\s*\|\s*([\d.]+)\s*\|\s*Total\s*\|/m';

        if (!preg_match($pattern, $this->getBehatOutput(), $matches)) {
            throw new RuntimeException("The console didn't show the total row.\nOutput:\n" . $this->getBehatOutput());
        }

        if ((int) $matches[1] !== (int) $count || (float) $matches[2] < (float) $seconds) {
            throw new RuntimeException(sprintf(
                'Expected a total of %d step executions taking at least %s seconds, got %d taking %s seconds.',
                $count,
                $seconds,
                $matches[1],
                $matches[2]
            ));
        }
    }

    #[Then('I should not see any step times')]
    public function iShouldNotSeeAnyStepTimes(): void
    {
        foreach ([self::TABLE_HEADER, self::CSV_SAVED_MESSAGE] as $message) {
            if (mb_strpos($this->getBehatOutput(), $message) !== false) {
                throw new RuntimeException(sprintf(
                    "Behat output contained \"%s\".\nOutput:\n%s",
                    $message,
                    $this->getBehatOutput()
                ));
            }
        }
    }

    #[Then('the csv file should contain the step :step')]
    public function theCsvFileShouldContainTheStep(string $step): void
    {
        $stepNames = array_column($this->readTheSavedCsvFile(), 3);

        if (!in_array($step, $stepNames, true)) {
            throw new RuntimeException(sprintf(
                "The csv file did not contain the step \"%s\". Steps in the file:\n%s",
                $step,
                implode("\n", $stepNames)
            ));
        }
    }

    #[Then('the csv file should have the columns:')]
    public function theCsvFileShouldHaveTheColumns(TableNode $columns): void
    {
        $expected = array_column($columns->getRows(), 0);
        $header = $this->readTheSavedCsvFile()[0];

        if ($header !== $expected) {
            throw new RuntimeException(sprintf(
                "Expected the csv columns:\n%s\nThe csv file has:\n%s",
                implode("\n", $expected),
                implode("\n", $header)
            ));
        }
    }

    #[Then('the csv file should show the step :step called :count times')]
    public function theCsvFileShouldShowTheStepCalled(string $step, string $count): void
    {
        $row = $this->findCsvRow($step);

        if ($row[1] !== (string) $count) {
            throw new RuntimeException(sprintf('Expected "%s" to be called %d times, the csv file shows %s.', $step, $count, $row[1]));
        }
    }

    #[Then('the csv file should show an average between :min and :max seconds for the step :step')]
    public function theCsvFileShouldShowAnAverageBetween(string $min, string $max, string $step): void
    {
        $row = $this->findCsvRow($step);

        if ((float) $row[0] < (float) $min || (float) $row[0] > (float) $max) {
            throw new RuntimeException(sprintf('Expected an average between %s and %s seconds, got %s.', $min, $max, $row[0]));
        }
    }

    #[Then('the csv file should show a total cost of the average times the called count for each step')]
    public function theCsvFileShouldShowTheTotalCostOfEachStep(): void
    {
        foreach (array_slice($this->readTheSavedCsvFile(), 1) as $row) {
            $expected = (float) $row[0] * (int) $row[1];
            // Both are rounded to 5 decimals: the average's rounding is multiplied by the called count
            $allowedDifference = 0.000005 * ((int) $row[1] + 1);

            if (abs((float) $row[2] - $expected) > $allowedDifference) {
                throw new RuntimeException(sprintf(
                    'Expected a total cost of %s for the step "%s", got %s.',
                    $expected,
                    $row[3],
                    $row[2]
                ));
            }
        }
    }

    #[Then('the console should show the same rows as the csv file')]
    public function theConsoleShouldShowTheSameRowsAsTheCsvFile(): void
    {
        $csvRows = $this->readTheSavedCsvFile();
        $consoleRows = $this->readTheConsoleTable();

        if ($consoleRows !== $csvRows) {
            throw new RuntimeException(sprintf(
                "The console table and the csv file differ.\nConsole:\n%s\nCsv file:\n%s",
                json_encode($consoleRows, JSON_PRETTY_PRINT),
                json_encode($csvRows, JSON_PRETTY_PRINT)
            ));
        }
    }

    #[Then('the csv file should not contain the step :step')]
    public function theCsvFileShouldNotContainTheStep(string $step): void
    {
        if (in_array($step, array_column($this->readTheSavedCsvFile(), 3), true)) {
            throw new RuntimeException(sprintf('The csv file contained the step "%s".', $step));
        }
    }

    #[Then('the csv file should list the steps by total cost, highest first')]
    public function theCsvFileShouldListTheStepsByTotalCost(): void
    {
        $totalCosts = array_map('floatval', array_column(array_slice($this->readTheSavedCsvFile(), 1), 2));
        $sorted = $totalCosts;
        rsort($sorted);

        if ($totalCosts !== $sorted) {
            throw new RuntimeException('The steps are not listed by total cost, highest first: ' . implode(', ', $totalCosts));
        }
    }

    #[Then('the csv file should show the times in seconds with 5 decimals')]
    public function theCsvFileShouldShowTheTimesWith5Decimals(): void
    {
        $timeColumns = [0 => 'Average execution Time', 2 => 'Total Cost', 4 => 'Max execution time', 5 => 'Standard deviation'];

        foreach (array_slice($this->readTheSavedCsvFile(), 1) as $row) {
            foreach ($timeColumns as $column => $name) {
                if (!preg_match('/^\d+\.\d{5}$/', $row[$column])) {
                    throw new RuntimeException(sprintf('%s of the step "%s" is "%s".', $name, $row[3], $row[$column]));
                }
            }
        }
    }

    #[Then('the csv file should show the slowest run of the step :step at :location')]
    public function theCsvFileShouldShowTheSlowestRunAt(string $step, string $location): void
    {
        $row = $this->findCsvRow($step);

        if ($row[6] !== $location) {
            throw new RuntimeException(sprintf('Expected the slowest run at %s, the csv file shows %s.', $location, $row[6]));
        }
    }

    #[Then('the csv file should show a max execution time of at least :seconds seconds for the step :step')]
    public function theCsvFileShouldShowAMaxExecutionTimeOfAtLeast(string $seconds, string $step): void
    {
        $row = $this->findCsvRow($step);

        if ((float) $row[4] < (float) $seconds) {
            throw new RuntimeException(sprintf('Expected a max execution time of at least %s, got %s.', $seconds, $row[4]));
        }
    }

    #[Then('the csv file should show a standard deviation of at least :seconds seconds for the step :step')]
    public function theCsvFileShouldShowAStandardDeviationOfAtLeast(string $seconds, string $step): void
    {
        $row = $this->findCsvRow($step);

        if ((float) $row[5] < (float) $seconds) {
            throw new RuntimeException(sprintf('Expected a standard deviation of at least %s, got %s.', $seconds, $row[5]));
        }
    }

    /**
     * @return string[] the csv row of the step
     */
    private function findCsvRow(string $step): array
    {
        foreach ($this->readTheSavedCsvFile() as $row) {
            if ($row[3] === $step) {
                return $row;
            }
        }

        throw new RuntimeException(sprintf('The csv file did not contain the step "%s".', $step));
    }

    /**
     * Reads the csv file named in the Behat output. Exactly one file must have been saved.
     *
     * @return list<string[]> the rows of the file
     */
    private function readTheSavedCsvFile(): array
    {
        $pattern = '/' . preg_quote(self::CSV_SAVED_MESSAGE, '/') . ' (\S+\.csv)/';
        preg_match_all($pattern, $this->getBehatOutput(), $matches);

        if (count($matches[1]) !== 1) {
            throw new RuntimeException(sprintf(
                "Expected one saved csv file, found %d.\nOutput:\n%s",
                count($matches[1]),
                $this->getBehatOutput()
            ));
        }

        $file = fopen($matches[1][0], 'r');
        if ($file === false) {
            throw new RuntimeException('Cannot open the csv file ' . $matches[1][0]);
        }

        $rows = [];
        while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
            // fgetcsv() gives null for an empty line: the file has none, but keep every cell a string
            $rows[] = array_map(fn (?string $cell): string => (string) $cell, $row);
        }
        fclose($file);

        return $rows;
    }

    /**
     * Reads the step times table from the console output: the header and the step rows, without the total row.
     *
     * @return list<string[]> the rows of the table, each a list of its cells
     */
    private function readTheConsoleTable(): array
    {
        preg_match_all('/^\|(.*)\|$/m', $this->getBehatOutput(), $matches);

        $rows = [];
        foreach ($matches[1] as $line) {
            $row = array_map('trim', explode('|', $line));
            $isTotalRow = $row[0] === '' && $row[3] === 'Total';

            if (!$isTotalRow) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private function getBehatOutput(): string
    {
        return $this->getBehatProcess()->getOutput() . $this->getBehatProcess()->getErrorOutput();
    }

    private function getBehatProcess(): Process
    {
        if ($this->behatProcess === null) {
            throw new LogicException('Behat has not run yet in this scenario: run it with a "When I run Behat" step first.');
        }

        return $this->behatProcess;
    }

    /**
     * @param string[] $parameters
     */
    private function runBehat(array $parameters): void
    {
        $behat = dirname(__DIR__, 2) . '/bin/behat';

        // --no-interaction: Behat must never wait for an answer, for example about undefined steps
        $command = array_merge([PHP_BINARY, $behat, '--no-interaction'], $parameters);
        $this->behatProcess = new Process($command, $this->workingDirectory, null, null, 60);
        $this->behatProcess->run();
    }

    private function substituteParameters(string $text): string
    {
        return str_replace(
            ['%temp-dir%', '%working-dir%'],
            [sys_get_temp_dir(), $this->workingDirectory],
            $text
        );
    }
}
