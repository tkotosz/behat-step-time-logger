<?php

namespace Bex\Behat\StepTimeLoggerExtension\Service;

class StepTimeLogger
{
    /**
     * @var float
     */
    private $lastStepStartTime;

    /**
     * @var array
     */
    private $calledSteps = [];

    /**
     * @var array
     */
    private $executionTimes = [];

    /**
     * Where each step's slowest execution happened: step name => ['time' => float, 'location' => string|null]
     *
     * @var array
     */
    private $slowestExecutions = [];

    /**
     * @param string $stepName
     */
    public function logStepStarted($stepName)
    {
        $this->calledSteps[] = $stepName;
        $this->lastStepStartTime = microtime(true);
    }

    /**
     * @param string      $stepName
     * @param string|null $location the step in its feature file, for example features/cart.feature:12
     */
    public function logStepFinished($stepName, $location = null)
    {
        $executionTime = microtime(true) - $this->lastStepStartTime;
        $this->executionTimes[$stepName][] = $executionTime;

        if (!isset($this->slowestExecutions[$stepName]) || $executionTime > $this->slowestExecutions[$stepName]['time']) {
            $this->slowestExecutions[$stepName] = ['time' => $executionTime, 'location' => $location];
        }
    }

    /**
     * @return bool
     */
    public function hasLogs()
    {
        return !empty($this->executionTimes);
    }

    /**
     * @return void
     */
    public function clearLogs()
    {
        $this->calledSteps = [];
        $this->executionTimes = [];
        $this->slowestExecutions = [];
    }

    /**
     * @return array
     */
    public function getCalledCounts()
    {
        return array_count_values($this->calledSteps);
    }

    /**
     * @return array
     */
    public function getAvegrageExecutionTimes()
    {
        $avgTimes = [];

        foreach ($this->executionTimes as $stepName => $executionTimes) {
            $avgTimes[$stepName] = array_sum($executionTimes) / count($executionTimes);
        }

        arsort($avgTimes);

        return $avgTimes;
    }

    /**
     * @return \Generator
     */
    public function executionInformationGenerator()
    {
        foreach ($this->executionTimes as $stepName => $executionTimes) {
            $totalExecutions = count($executionTimes);
            $mean = array_sum($executionTimes) / $totalExecutions;
            $avgExecutionTime = round($mean, 5);

            yield $stepName => [
                'avg_execution_time' => $avgExecutionTime,
                'total_executions' => $totalExecutions,
                'total_cost' => $avgExecutionTime * $totalExecutions,
                'max_execution_time' => round($this->slowestExecutions[$stepName]['time'], 5),
                'standard_deviation' => round($this->standardDeviation($executionTimes, $mean), 5),
                'slowest_at' => (string) $this->slowestExecutions[$stepName]['location'],
            ];
        }
    }

    /**
     * Population standard deviation: how much the execution times of a step differ from their mean
     *
     * @param float[] $executionTimes
     * @param float   $mean
     *
     * @return float
     */
    private function standardDeviation(array $executionTimes, $mean)
    {
        $squaredDifferences = 0;

        foreach ($executionTimes as $executionTime) {
            $squaredDifferences += ($executionTime - $mean) ** 2;
        }

        return sqrt($squaredDifferences / count($executionTimes));
    }
}
