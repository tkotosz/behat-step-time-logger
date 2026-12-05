<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\ServiceContainer;

use Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter\OutputPrinterInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class Config
{
    public const CONFIG_KEY_ENABLED_ALWAYS = 'enabled_always';
    public const CONFIG_KEY_OUTPUT_DIRECTORY = 'output_directory';
    public const CONFIG_KEY_FORMAT = 'output';

    private bool $enabled;

    private string $outputDirectory;

    /** @var string[] output types: 'console', 'csv' */
    private array $outputFormats;

    /**
     * @param array{enabled_always: bool, output_directory: string, output: string[]} $config
     */
    public function __construct(private readonly ContainerBuilder $container, array $config)
    {
        $this->enabled = $config[self::CONFIG_KEY_ENABLED_ALWAYS];
        $this->outputDirectory = $config[self::CONFIG_KEY_OUTPUT_DIRECTORY];
        $this->outputFormats = $config[self::CONFIG_KEY_FORMAT];
    }

    public function enableLogging(): void
    {
        $this->enabled = true;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getOutputDirectory(): string
    {
        return $this->outputDirectory;
    }

    /**
     * @return OutputPrinterInterface[]
     */
    public function getOutputPrinters(): array
    {
        $printers = [];

        foreach ($this->outputFormats as $format) {
            $serviceId = OutputPrinterInterface::SERVICE_ID_PREFIX . '.' . $format;
            $printer = $this->container->get($serviceId);
            if (!$printer instanceof OutputPrinterInterface) {
                throw new \LogicException(sprintf('The service %s is not an output printer.', $serviceId));
            }

            $printer->configure($this);
            $printers[] = $printer;
        }

        return $printers;
    }
}
