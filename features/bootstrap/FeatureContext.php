<?php

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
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
    const TABLE_HEADER = '| Average execution Time | Called count | Total Cost | Step name';
    const CSV_SAVED_MESSAGE = 'Step time log has been saved. Open at';

    /** @var Filesystem */
    private $filesystem;

    /** @var string */
    private $workingDirectory;

    /** @var Process|null */
    private $behatProcess;

    public function __construct()
    {
        $this->filesystem = new Filesystem();
    }

    #[BeforeScenario]
    public function createWorkingDirectory()
    {
        $this->workingDirectory = sys_get_temp_dir() . '/behat-step-time-logger-test-' . bin2hex(random_bytes(6));
        $this->filesystem->mkdir($this->workingDirectory . '/features/bootstrap');
        $this->behatProcess = null;
    }

    #[AfterScenario]
    public function removeWorkingDirectory()
    {
        $this->filesystem->remove($this->workingDirectory);
    }

    #[Given('I have the configuration:')]
    public function iHaveTheConfiguration(PyStringNode $config)
    {
        $this->filesystem->dumpFile($this->workingDirectory . '/behat.php', $config->getRaw());
    }

    #[Given('I have the feature:')]
    public function iHaveTheFeature(PyStringNode $content)
    {
        $this->filesystem->dumpFile($this->workingDirectory . '/features/feature.feature', $content->getRaw());
    }

    #[Given('I have the feature :path:')]
    public function iHaveTheFeatureAt($path, PyStringNode $content)
    {
        $this->filesystem->dumpFile($this->workingDirectory . '/' . $path, $content->getRaw());
    }

    #[Given('I have the context:')]
    public function iHaveTheContext(PyStringNode $definition)
    {
        $this->filesystem->dumpFile(
            $this->workingDirectory . '/features/bootstrap/FeatureContext.php',
            $definition->getRaw()
        );
    }

    #[When('I run Behat')]
    public function iRunBehat()
    {
        $this->runBehat([]);
    }

    #[When('I run Behat with :parameters parameter')]
    public function iRunBehatWithParameter($parameters)
    {
        $this->runBehat(explode(' ', $parameters));
    }

    #[Then('I should see the message :message')]
    public function iShouldSeeTheMessage($message)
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
    public function iShouldSeeTheStepTimesOnTheConsole()
    {
        $this->iShouldSeeTheMessage(self::TABLE_HEADER);
    }

    #[Then('I should see the step times on the console once')]
    public function iShouldSeeTheStepTimesOnTheConsoleOnce()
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

    #[Then('the console should show the step :step')]
    public function theConsoleShouldShowTheStep($step)
    {
        $this->iShouldSeeTheMessage('| ' . $step . ' ');
    }

    #[Then('the console should show a total of :count step executions taking at least :seconds seconds')]
    public function theConsoleShouldShowATotal($count, $seconds)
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
    public function iShouldNotSeeAnyStepTimes()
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
    public function theCsvFileShouldContainTheStep($step)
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

    #[Then('the csv file should show the slowest run of the step :step at :location')]
    public function theCsvFileShouldShowTheSlowestRunAt($step, $location)
    {
        $row = $this->findCsvRow($step);

        if ($row[6] !== $location) {
            throw new RuntimeException(sprintf('Expected the slowest run at %s, the csv file shows %s.', $location, $row[6]));
        }
    }

    #[Then('the csv file should show a max execution time of at least :seconds seconds for the step :step')]
    public function theCsvFileShouldShowAMaxExecutionTimeOfAtLeast($seconds, $step)
    {
        $row = $this->findCsvRow($step);

        if ((float) $row[4] < (float) $seconds) {
            throw new RuntimeException(sprintf('Expected a max execution time of at least %s, got %s.', $seconds, $row[4]));
        }
    }

    #[Then('the csv file should show a standard deviation of at least :seconds seconds for the step :step')]
    public function theCsvFileShouldShowAStandardDeviationOfAtLeast($seconds, $step)
    {
        $row = $this->findCsvRow($step);

        if ((float) $row[5] < (float) $seconds) {
            throw new RuntimeException(sprintf('Expected a standard deviation of at least %s, got %s.', $seconds, $row[5]));
        }
    }

    /**
     * @param string $step
     *
     * @return string[] the csv row of the step
     */
    private function findCsvRow($step)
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
     * @return array[] the rows of the file
     */
    private function readTheSavedCsvFile()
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
        $rows = [];
        while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($file);

        return $rows;
    }

    /**
     * @return string
     */
    private function getBehatOutput()
    {
        return $this->behatProcess->getOutput() . $this->behatProcess->getErrorOutput();
    }

    /**
     * @param string[] $parameters
     */
    private function runBehat(array $parameters)
    {
        $behat = dirname(__DIR__, 2) . '/bin/behat';

        // --no-interaction: Behat must never wait for an answer, for example about undefined steps
        $command = array_merge([PHP_BINARY, $behat, '--no-interaction'], $parameters);
        $this->behatProcess = new Process($command, $this->workingDirectory, null, null, 60);
        $this->behatProcess->run();
    }

    /**
     * @param string $text
     *
     * @return string
     */
    private function substituteParameters($text)
    {
        return str_replace(
            ['%temp-dir%', '%working-dir%'],
            [sys_get_temp_dir(), $this->workingDirectory],
            $text
        );
    }
}
