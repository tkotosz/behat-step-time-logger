<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter;

/**
 * Formats a time for the output: seconds with 5 decimals, for example 0.00005 (instead of 5.0E-5)
 */
final class Seconds
{
    public static function format(float $seconds): string
    {
        return number_format($seconds, 5, '.', '');
    }
}
