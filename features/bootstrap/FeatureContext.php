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
        $output = $this->behatProcess->getOutput() . $this->behatProcess->getErrorOutput();

        if (mb_strpos($output, $message) === false) {
            throw new RuntimeException(sprintf(
                "Behat output did not contain the message \"%s\".\nOutput:\n%s",
                $message,
                $output
            ));
        }
    }

    #[Then('I should see the step times on the console')]
    public function iShouldSeeTheStepTimesOnTheConsole()
    {
        $this->iShouldSeeTheMessage('| Average execution Time | Called count | Total Cost | Step name');
    }

    /**
     * @param string[] $parameters
     */
    private function runBehat(array $parameters)
    {
        $behat = dirname(__DIR__, 2) . '/bin/behat';

        $this->behatProcess = new Process(array_merge([PHP_BINARY, $behat], $parameters), $this->workingDirectory);
        $this->behatProcess->run();
    }

    /**
     * @param string $text
     *
     * @return string
     */
    private function substituteParameters($text)
    {
        return str_replace('%temp-dir%', sys_get_temp_dir(), $text);
    }
}
