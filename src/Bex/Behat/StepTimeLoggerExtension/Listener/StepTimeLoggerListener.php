<?php

namespace Bex\Behat\StepTimeLoggerExtension\Listener;

use Behat\Behat\EventDispatcher\Event\AfterStepTested;
use Behat\Behat\EventDispatcher\Event\BeforeStepTested;
use Behat\Behat\EventDispatcher\Event\StepTested;
use Behat\Testwork\EventDispatcher\Event\ExerciseCompleted;
use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\Config;
use Bex\Behat\StepTimeLoggerExtension\Service\StepTimeLogger;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class StepTimeLoggerListener implements EventSubscriberInterface
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var StepTimeLogger
     */
    private $stepTimeLogger;

    /**
     * @param Config         $config
     * @param StepTimeLogger $stepTimeLogger
     */
    public function __construct(Config $config, StepTimeLogger $stepTimeLogger)
    {
        $this->config = $config;
        $this->stepTimeLogger = $stepTimeLogger;
    }

    /**
     * {@inheritdoc}
     */
    public static function getSubscribedEvents(): array
    {
        return [
            StepTested::BEFORE => 'stepStarted',
            StepTested::AFTER => 'stepFinished',
            // Once per Behat run, after all suites: one report with the steps of every suite
            ExerciseCompleted::AFTER => 'exerciseFinished'
        ];
    }

    /**
     * @param BeforeStepTested $event
     */
    public function stepStarted(BeforeStepTested $event)
    {
        if ($this->config->isEnabled()) {
            $this->stepTimeLogger->logStepStarted($event->getStep()->getText());
        }
    }

    /**
     * @param AfterStepTested $event
     */
    public function stepFinished(AfterStepTested $event)
    {
        if ($this->config->isEnabled()) {
            $this->stepTimeLogger->logStepFinished($event->getStep()->getText(), $this->getLocation($event));
        }
    }

    /**
     * The step in its feature file, relative to the current folder when it's inside it: features/cart.feature:12
     *
     * @param AfterStepTested $event
     *
     * @return string|null
     */
    private function getLocation(AfterStepTested $event)
    {
        $file = $event->getFeature()->getFile();

        if ($file === null) {
            return null;
        }

        $currentFolder = getcwd() . DIRECTORY_SEPARATOR;
        if (str_starts_with($file, $currentFolder)) {
            $file = substr($file, strlen($currentFolder));
        }

        return $file . ':' . $event->getStep()->getLine();
    }

    /**
     * @return void
     */
    public function exerciseFinished()
    {
        if ($this->config->isEnabled() && $this->stepTimeLogger->hasLogs()) {
            foreach ($this->config->getOutputPrinters() as $printer) {
                $printer->printLogs($this->stepTimeLogger->executionInformationGenerator());
            }

            $this->stepTimeLogger->clearLogs();
        }
    }
}
