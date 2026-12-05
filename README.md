Behat-StepTimeLoggerExtension
=========================
[![License](https://poser.pugx.org/bex/behat-step-time-logger/license)](https://packagist.org/packages/bex/behat-step-time-logger)
[![Latest Stable Version](https://poser.pugx.org/bex/behat-step-time-logger/version)](https://packagist.org/packages/bex/behat-step-time-logger)
[![CI](https://github.com/tkotosz/behat-step-time-logger/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/behat-step-time-logger/actions/workflows/ci.yml)

Behat-StepTimeLoggerExtension helps you find slow behat scenario steps by logging the step times.

Requirements
------------

- PHP 8.2 or newer
- Behat 4

On Behat 3, use version 3 of this extension (PHP 8.1 and Behat 3.17 or newer). On older versions, use version 2.

Installation
------------

Install it with composer:

```bash
composer require --dev bex/behat-step-time-logger
```

Configuration
-------------

Enable the extension in `behat.php`:

```php
<?php

use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;

return (new Config())
    ->withProfile(
        (new Profile('default'))
            ->withExtension(new Extension(StepTimeLoggerExtension::class))
    );
```

The extension has these settings. All of them are optional:

```php
new Extension(StepTimeLoggerExtension::class, [
    // Output printers: 'console', 'csv', or both: ['console', 'csv']. Default: 'console'
    'output' => ['console', 'csv'],

    // Log the step times on every run, even without the --log-step-times flag. Default: false
    'enabled_always' => true,

    // Folder of the csv files. Default: the steptimelogger folder in the system's temp folder (for example /tmp/steptimelogger)
    // %paths.base% is the project folder (where the Behat configuration file is)
    'output_directory' => '%paths.base%/var/step-times',
])
```

Usage
-----

When debugging a particular scenario, use the `--log-step-times` flag at the cli:

```bash
vendor/bin/behat --log-step-times
```

Or use the `enabled_always` setting to run the logger every time. (See the configuration section)

The extension reports once per Behat run, after all suites, with the steps of every suite together. A run without any
steps reports nothing. The csv file name contains the time and the process id, so parallel Behat processes each write
their own file.

What is measured:

- Each step is timed together with its `@BeforeStep` and `@AfterStep` hooks: that's how long the step takes in a run,
  and hooks often do work for the specific step.
- Only steps whose definition ran are counted (passed, failed or pending). Skipped steps (after a failed step) and
  undefined steps are left out, so a `--dry-run` reports nothing.
- Steps are grouped by their text, so `I wait "1" s` and `I wait "2" s` get a row each.

Example output
--------------

```bash
+------------------------+--------------+------------+----------------------------------------+--------------------+--------------------+----------------------------+
| Average execution Time | Called count | Total Cost | Step name                              | Max execution time | Standard deviation | Slowest at                 |
+------------------------+--------------+------------+----------------------------------------+--------------------+--------------------+----------------------------+
| 1.73161                | 2            | 3.46322    | I am on page "test-product.html"       | 2.91204            | 1.18043            | features/product.feature:8 |
| 0.30817                | 1            | 0.30817    | I should see "$99,999.00" as the price | 0.30817            | 0.00000            | features/product.feature:9 |
| 0.05326                | 2            | 0.10652    | I should see "Add to Compare"          | 0.06112            | 0.00786            | features/compare.feature:5 |
+------------------------+--------------+------------+----------------------------------------+--------------------+--------------------+----------------------------+
|                        | 5            | 3.87791    | Total                                  |                    |                    |                            |
+------------------------+--------------+------------+----------------------------------------+--------------------+--------------------+----------------------------+
```

```bash
Step time log has been saved. Open at /tmp/steptimelogger/step-times-1447580698-12345.csv
```

The columns, for each step:

- **Average execution Time** and **Called count**
- **Total Cost**: the time spent in all its runs. The steps are listed by this column, highest first.
- **Max execution time**: its slowest run
- **Standard deviation**: how much its times differ. A high value means it's much slower in some scenarios than in
  others: check **Slowest at**, the feature file and line of its slowest run.

Times are in seconds, with 5 decimals. The last row of the console table is the total: all step executions and the time
spent in them. The csv file has the same columns, without the total row.

Upgrading from version 3
------------------------

- Version 4 needs PHP 8.2 and Behat 4. On Behat 3, keep using version 3.
- Behat 4 reads its configuration only from `behat.php`, and accepts the extension only by its full class name (see
  Configuration).
- The extension's PHP classes have parameter and return types, and the files use strict types.

The step times are measured and reported the same way as in version 3.

Upgrading from version 2 to 3
-----------------------------

- Version 3 needs PHP 8.1 and Behat 3.17 or newer.
- Behat 4 doesn't accept the short extension name `Bex\Behat\StepTimeLoggerExtension` anymore. Use the full class name
  `Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension` (works with Behat 3 too), and move the
  configuration to `behat.php`.
- The csv files are written in standard csv format: a backslash in a step name is no longer an escape character.
- The step times are reported once per Behat run instead of once per suite, and the csv file name also contains the
  process id: `step-times-<time>-<process id>.csv`.
- The console table and the csv file have three new columns after the step name: Max execution time, Standard
  deviation and Slowest at. The original columns keep their positions.
- Skipped and undefined steps are no longer counted as runs of about 0 seconds, which made the averages too low. A
  `--dry-run` no longer prints a report.
- The steps are listed by total cost, highest first (they were in the order they first ran).
- Times always have 5 decimals (`0.00005` instead of `5.0E-5`), and the total cost is the sum of the step's runs
  instead of the rounded average × the called count.

Development
-----------

The tests run Behat with this extension on small test projects. Run them with Docker:

```bash
docker compose run --rm php composer update
docker compose run --rm php bin/behat
docker compose run --rm php bin/phpstan analyse
```

PHPStan checks the code at its strictest level (`phpstan.dist.neon`), with the newest dependencies.

Choose another PHP version with `PHP_VERSION`, for example the oldest supported one with the oldest dependencies:

```bash
PHP_VERSION=8.2 docker compose run --rm php composer update --prefer-lowest
PHP_VERSION=8.2 docker compose run --rm php bin/behat
```
