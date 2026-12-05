<?php

declare(strict_types=1);

namespace Bex\Behat\StepTimeLoggerExtension\ServiceContainer;

use Behat\Testwork\Cli\ServiceContainer\CliExtension;
use Behat\Testwork\EventDispatcher\ServiceContainer\EventDispatcherExtension;
use Behat\Testwork\ServiceContainer\Extension;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use Bex\Behat\StepTimeLoggerExtension\Cli\StepTimeLoggerController;
use Bex\Behat\StepTimeLoggerExtension\Listener\StepTimeLoggerListener;
use Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter\Console;
use Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter\Csv;
use Bex\Behat\StepTimeLoggerExtension\Service\OutputPrinter\OutputPrinterInterface;
use Bex\Behat\StepTimeLoggerExtension\Service\StepTimeLogger;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The entry point of the extension: its settings and services
 */
class StepTimeLoggerExtension implements Extension
{
    public const CONFIG_KEY = 'steptimelogger';

    public const CONFIG_ID = 'bex.step_time_logger_extension.config';
    public const FILESYSTEM_ID = 'bex.step_time_logger_extension.filesystem';
    public const STEP_TIME_LOGGER_ID = 'bex.step_time_logger_extension.step_time_logger';
    public const CLI_CONTROLLER_ID = 'bex.step_time_logger_extension.cli_controller';
    public const LISTENER_ID = 'bex.step_time_logger_extension.steptimelogger_listener';

    private const OUTPUT_TYPES = ['console', 'csv'];

    public function getConfigKey(): string
    {
        return self::CONFIG_KEY;
    }

    public function process(ContainerBuilder $container): void
    {
    }

    public function initialize(ExtensionManager $extensionManager): void
    {
    }

    public function configure(ArrayNodeDefinition $builder): void
    {
        $builder
            ->children()
                ->booleanNode('enabled_always')
                    ->defaultFalse()
                ->end()
                ->scalarNode('output_directory')
                    ->defaultValue(sys_get_temp_dir() . DIRECTORY_SEPARATOR . self::CONFIG_KEY)
                ->end()
                ->arrayNode('output')
                    ->defaultValue(['console'])
                    ->beforeNormalization()
                        // A single output type can be given as a string: 'csv' means ['csv']
                        ->always(fn ($value): array => empty($value) ? ['console'] : (array) $value)
                    ->end()
                    ->validate()
                        ->always($this->validateOutputTypes(...))
                    ->end()
                    ->prototype('scalar')->end()
                ->end()
            ->end();
    }

    public function load(ContainerBuilder $container, array $config): void
    {
        /** @var array{enabled_always: bool, output_directory: string, output: string[]} $config the shape configure() defines */
        $projectFolder = $container->getParameter('paths.base');
        if (!is_string($projectFolder)) {
            throw new \LogicException('Behat did not set the paths.base parameter (the project folder).');
        }

        // Behat doesn't resolve its parameters in extension settings: resolve %paths.base% (the project folder) here
        $config['output_directory'] = str_replace('%paths.base%', $projectFolder, $config['output_directory']);

        $container->set(self::CONFIG_ID, new Config($container, $config));

        $container->setDefinition(self::FILESYSTEM_ID, new Definition(Filesystem::class));
        $container->setDefinition(self::STEP_TIME_LOGGER_ID, new Definition(StepTimeLogger::class));

        $controller = new Definition(StepTimeLoggerController::class, [new Reference(self::CONFIG_ID)]);
        $controller->addTag(CliExtension::CONTROLLER_TAG, ['priority' => 1]);
        $container->setDefinition(self::CLI_CONTROLLER_ID, $controller);

        $listener = new Definition(StepTimeLoggerListener::class, [
            new Reference(self::CONFIG_ID),
            new Reference(self::STEP_TIME_LOGGER_ID),
        ]);
        $listener->addTag(EventDispatcherExtension::SUBSCRIBER_TAG);
        $container->setDefinition(self::LISTENER_ID, $listener);

        // Output printers are public: Config looks them up by name, see Config::getOutputPrinters()
        $console = new Definition(Console::class, [new Reference(CliExtension::OUTPUT_ID)]);
        $console->setPublic(true);
        $container->setDefinition(OutputPrinterInterface::SERVICE_ID_PREFIX . '.console', $console);

        $csv = new Definition(Csv::class, [
            new Reference(CliExtension::OUTPUT_ID),
            new Reference(self::FILESYSTEM_ID),
        ]);
        $csv->setPublic(true);
        $container->setDefinition(OutputPrinterInterface::SERVICE_ID_PREFIX . '.csv', $csv);
    }

    /**
     * @param string[] $outputTypes
     *
     * @return string[]
     */
    private function validateOutputTypes(array $outputTypes): array
    {
        $invalid = array_diff($outputTypes, self::OUTPUT_TYPES);

        if ($invalid !== []) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid output types: %s. Allowed types: %s',
                implode(',', $invalid),
                implode(',', self::OUTPUT_TYPES)
            ));
        }

        return $outputTypes;
    }
}
