<?php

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
 * This class is the entry point of the step time logger extension
 *
 * @license http://opensource.org/licenses/MIT The MIT License
 */
class StepTimeLoggerExtension implements Extension
{
    const CONFIG_KEY = 'steptimelogger';

    const CONFIG_ID = 'bex.step_time_logger_extension.config';
    const FILESYSTEM_ID = 'bex.step_time_logger_extension.filesystem';
    const STEP_TIME_LOGGER_ID = 'bex.step_time_logger_extension.step_time_logger';
    const CLI_CONTROLLER_ID = 'bex.step_time_logger_extension.cli_controller';
    const LISTENER_ID = 'bex.step_time_logger_extension.steptimelogger_listener';

    /**
     * {@inheritdoc}
     */
    public function getConfigKey(): string
    {
        return self::CONFIG_KEY;
    }

    /**
     * {@inheritdoc}
     */
    public function process(ContainerBuilder $container): void
    {
        // nothing to do here
    }

    /**
     * {@inheritdoc}
     */
    public function initialize(ExtensionManager $extensionManager): void
    {
        // nothing to do here
    }

    /**
     * {@inheritdoc}
     */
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
                        ->always($this->getOutputTypeInitializer())
                    ->end()
                    ->validate()
                        ->always($this->getOutputTypeValidator())
                    ->end()
                    ->prototype('scalar')->end()
                ->end()
            ->end();
    }

    /**
     * {@inheritdoc}
     */
    public function load(ContainerBuilder $container, array $config): void
    {
        // Behat doesn't resolve its parameters in extension settings: resolve %paths.base% (the project folder) here
        $config['output_directory'] = str_replace(
            '%paths.base%',
            $container->getParameter('paths.base'),
            $config['output_directory']
        );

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
     * @return \Closure
     */
    private function getOutputTypeInitializer()
    {
        return function ($value) {
            $value = empty($value) ? ['console'] : $value;
            return is_array($value) ? $value : [$value];
        };
    }

    /**
     * @return \Closure
     */
    private function getOutputTypeValidator()
    {
        return function ($value) {
            $allowed = ['console', 'csv'];
            $invalid = array_diff($value, $allowed);

            if (!empty($invalid)) {
                $message = 'Invalid output types: %s. Allowed types: %s';
                throw new \InvalidArgumentException(sprintf($message, join(',', $invalid), join(',', $allowed)));
            }

            return $value;
        };
    }
}
