<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\Service;

/**
 * The measured times of one step over a Behat run. Times are in seconds, not rounded.
 */
final readonly class StepStatistics
{
    public function __construct(
        public string $stepName,
        public float $averageExecutionTime,
        public int $calledCount,
        public float $totalCost,
        public float $maxExecutionTime,
        public float $standardDeviation,
        // The feature file and line of the slowest run, for example features/cart.feature:12; empty if unknown
        public string $slowestAt,
    ) {
    }
}
