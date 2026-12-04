<?php

use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Behat\Config\Suite;
use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;

return (new Config())
    ->withProfile(
        (new Profile('default'))
            ->withSuite((new Suite('default'))->withContexts(FeatureContext::class))
            ->withExtension(new Extension(StepTimeLoggerExtension::class))
    );
