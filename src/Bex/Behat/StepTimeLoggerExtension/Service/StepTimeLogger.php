<?php

namespace Bex\Behat\StepTimeLoggerExtension\Service;

class StepTimeLogger
{
    /**
     * When the running step started, in nanoseconds from hrtime(): a monotonic clock, unaffected by system time changes
     *
     * @var int
     */
    private $lastStepStartTime;

    /**
     * The execution times of each step in seconds: step name => float[]
     *
     * @var array
     */
    private $executionTimes = [];

    /**
     * Where each step's slowest execution happened: step name => ['time' => float, 'location' => string|null]
     *
     * @var array
     */
    private $slowestExecutions = [];

    public function logStepStarted()
    {
        $this->lastStepStartTime = hrtime(true);
    }

    /**
     * @param string      $stepName
     * @param string|null $location the step in its feature file, for example features/cart.feature:12
     */
    public function logStepFinished($stepName, $location = null)
    {
        $executionTime = (hrtime(true) - $this->lastStepStartTime) / 1e9;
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
        $this->executionTimes = [];
        $this->slowestExecutions = [];
    }

    /**
     * The statistics of each step, the step with the highest total cost first. Times are in seconds, not rounded.
     *
     * @return \Generator
     */
    public function executionInformationGenerator()
    {
        $statistics = [];

        foreach ($this->executionTimes as $stepName => $executionTimes) {
            $totalExecutions = count($executionTimes);
            $totalCost = array_sum($executionTimes);
            $mean = $totalCost / $totalExecutions;

            $statistics[$stepName] = [
                'avg_execution_time' => $mean,
                'total_executions' => $totalExecutions,
                'total_cost' => $totalCost,
                'max_execution_time' => $this->slowestExecutions[$stepName]['time'],
                'standard_deviation' => $this->standardDeviation($executionTimes, $mean),
                'slowest_at' => (string) $this->slowestExecutions[$stepName]['location'],
            ];
        }

        uasort($statistics, function (array $a, array $b) {
            return $b['total_cost'] <=> $a['total_cost'];
        });

        yield from $statistics;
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
