<?php

namespace Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter;

/**
 * Formats a time for the output: seconds with 5 decimals, for example 0.00005 (instead of 5.0E-5)
 */
final class Seconds
{
    /**
     * @param float $seconds
     *
     * @return string
     */
    public static function format($seconds)
    {
        return number_format($seconds, 5, '.', '');
    }
}
