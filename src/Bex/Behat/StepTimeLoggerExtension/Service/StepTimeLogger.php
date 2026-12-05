<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\Service;

class StepTimeLogger
{
    /** When the running step started, in nanoseconds from hrtime(): a monotonic clock, unaffected by system time changes */
    private int $lastStepStartTime = 0;

    /** @var array<string, float[]> the execution times of each step in seconds, by step name */
    private array $executionTimes = [];

    /** @var array<string, array{time: float, location: ?string}> where each step's slowest execution happened */
    private array $slowestExecutions = [];

    public function logStepStarted(): void
    {
        $this->lastStepStartTime = hrtime(true);
    }

    /**
     * @param ?string $location the step in its feature file, for example features/cart.feature:12
     */
    public function logStepFinished(string $stepName, ?string $location = null): void
    {
        $executionTime = (hrtime(true) - $this->lastStepStartTime) / 1e9;
        $this->executionTimes[$stepName][] = $executionTime;

        if (!isset($this->slowestExecutions[$stepName]) || $executionTime > $this->slowestExecutions[$stepName]['time']) {
            $this->slowestExecutions[$stepName] = ['time' => $executionTime, 'location' => $location];
        }
    }

    public function hasLogs(): bool
    {
        return $this->executionTimes !== [];
    }

    public function clearLogs(): void
    {
        $this->executionTimes = [];
        $this->slowestExecutions = [];
    }

    /**
     * The statistics of each step by step name, the step with the highest total cost first. Times are in seconds, not
     * rounded.
     *
     * @return \Generator<string, array{
     *     avg_execution_time: float,
     *     total_executions: int,
     *     total_cost: float,
     *     max_execution_time: float,
     *     standard_deviation: float,
     *     slowest_at: string
     * }>
     */
    public function executionInformationGenerator(): \Generator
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

        uasort($statistics, fn (array $a, array $b): int => $b['total_cost'] <=> $a['total_cost']);

        yield from $statistics;
    }

    /**
     * Population standard deviation: how much the execution times of a step differ from their mean
     *
     * @param float[] $executionTimes
     */
    private function standardDeviation(array $executionTimes, float $mean): float
    {
        $squaredDifferences = 0.0;

        foreach ($executionTimes as $executionTime) {
            $squaredDifferences += ($executionTime - $mean) ** 2;
        }

        return sqrt($squaredDifferences / count($executionTimes));
    }
}
