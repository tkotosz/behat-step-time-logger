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
     * @return list<StepStatistics> the step with the highest total cost first
     */
    public function getStepStatistics(): array
    {
        $statistics = [];

        foreach ($this->executionTimes as $stepName => $executionTimes) {
            $calledCount = count($executionTimes);
            $totalCost = array_sum($executionTimes);
            $average = $totalCost / $calledCount;

            $statistics[] = new StepStatistics(
                stepName: $stepName,
                averageExecutionTime: $average,
                calledCount: $calledCount,
                totalCost: $totalCost,
                maxExecutionTime: $this->slowestExecutions[$stepName]['time'],
                standardDeviation: $this->standardDeviation($executionTimes, $average),
                slowestAt: (string) $this->slowestExecutions[$stepName]['location'],
            );
        }

        usort($statistics, fn (StepStatistics $a, StepStatistics $b): int => $b->totalCost <=> $a->totalCost);

        return $statistics;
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
