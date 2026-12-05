Feature: Logging step times
  In order to find slow scanerio steps
  As a developer
  I should see a step execution times

  Background:
    Given I have the feature:
      """
      Feature: Multi-step feature
      Scenario:
        Given I am a developer
        When I have a step which runs for "1" s
        And I have a step which runs for "0.5" s
        Then I have a step which runs for "0" s
      """
    And I have the context:
      """
      <?php
      use Behat\Behat\Context\Context;
      use Behat\Step\Given;
      class FeatureContext implements Context
      {
          #[Given('I am a developer')]
          function iAmADeveloper()
          {
              return true;
          }
          #[Given('I have a step which runs for :time s')]
          function iHaveAStepWhichRunsFor($time)
          {
              usleep((int) ((float) $time * 1000000));
          }
      }
      """

  Scenario: Print debug times to console
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then I should see the step times on the console
    And the console should show a total of 4 step executions taking at least 1.5 seconds

  Scenario: Print debug times to csv
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => 'csv',
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then I should see the message "Step time log has been saved. Open at %temp-dir%/steptimelogger/"
    And I should not see the step times on the console
    And the csv file should contain the step "I am a developer"
    And the csv file should contain the step 'I have a step which runs for "1" s'

  Scenario: Print debug times to csv to the configured folder
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => 'csv',
              'output_directory' => '/tmp/testdirectory',
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then I should see the message "Step time log has been saved. Open at /tmp/testdirectory"
    And the csv file should contain the step "I am a developer"

  Scenario: Print debug times to csv to a folder in the project
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => 'csv',
              'output_directory' => '%paths.base%/step-times',
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then I should see the message "Step time log has been saved. Open at %working-dir%/step-times/"
    And the csv file should contain the step "I am a developer"

  Scenario: Print debug times to csv and to console as well
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'csv'],
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then I should see the step times on the console
    And I should see the message "Step time log has been saved. Open at %temp-dir%/steptimelogger/"

  Scenario: No step times without the --log-step-times parameter
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'csv'],
          ]))
      );
      """
    When I run Behat
    Then I should not see any step times

  Scenario: Print debug times when the enabled_always config used
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'enabled_always' => true,
              'output' => 'csv',
          ]))
      );
      """
    When I run Behat
    Then I should see the message "Step time log has been saved. Open at %temp-dir%/steptimelogger/"

  Scenario: Log the steps of all suites in one report
    Given I have the feature "features/first/first.feature":
      """
      Feature: First feature
      Scenario:
        Given I am a developer
      """
    And I have the feature "features/second/second.feature":
      """
      Feature: Second feature
      Scenario:
        Given I have a step which runs for "0.1" s
      """
    And I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Behat\Config\Suite;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))
              ->withSuite((new Suite('first'))->withPaths('%paths.base%/features/first')->withContexts('FeatureContext'))
              ->withSuite((new Suite('second'))->withPaths('%paths.base%/features/second')->withContexts('FeatureContext'))
              ->withExtension(new Extension(StepTimeLoggerExtension::class, [
                  'output' => ['console', 'csv'],
              ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then I should see the step times on the console once
    And the console should show the step "I am a developer"
    And the console should show the step 'I have a step which runs for "0.1" s'
    And the csv file should contain the step "I am a developer"
    And the csv file should contain the step 'I have a step which runs for "0.1" s'

  Scenario: Log the steps of a single feature when several suites are configured
    Given I have the feature "features/first/first.feature":
      """
      Feature: First feature
      Scenario:
        Given I am a developer
      """
    And I have the feature "features/second/second.feature":
      """
      Feature: Second feature
      Scenario:
        Given I have a step which runs for "0.1" s
      """
    And I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Behat\Config\Suite;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))
              ->withSuite((new Suite('first'))->withPaths('%paths.base%/features/first')->withContexts('FeatureContext'))
              ->withSuite((new Suite('second'))->withPaths('%paths.base%/features/second')->withContexts('FeatureContext'))
              ->withExtension(new Extension(StepTimeLoggerExtension::class, [
                  'output' => ['console', 'csv'],
              ]))
      );
      """
    When I run Behat with "--log-step-times features/first/first.feature" parameter
    Then I should see the step times on the console once
    And the csv file should contain the step "I am a developer"

  Scenario: No report when no steps ran
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Behat\Config\Suite;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))
              ->withExtension(new Extension(StepTimeLoggerExtension::class, [
                  'output' => ['console', 'csv'],
              ]))
      );
      """
    When I run Behat with "--log-step-times --tags=@no-such-tag" parameter
    Then I should not see any step times

  Scenario: Show how much a step's times vary and where it was slowest
    Given I have the feature:
      """
      Feature: A step that is slow in one scenario
      Scenario: Fast
        Given I do some work
      Scenario: Slow
        Given I do some work
      """
    And I have the context:
      """
      <?php
      use Behat\Behat\Context\Context;
      use Behat\Step\Given;
      class FeatureContext implements Context
      {
          private static $calls = 0;
          #[Given('I do some work')]
          function iDoSomeWork()
          {
              // The second call is slow
              self::$calls++;
              usleep(self::$calls === 2 ? 400000 : 0);
          }
      }
      """
    And I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'csv'],
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then the console should show the step "I do some work"
    And the csv file should show a max execution time of at least 0.4 seconds for the step "I do some work"
    And the csv file should show a standard deviation of at least 0.15 seconds for the step "I do some work"
    And the csv file should show the slowest run of the step "I do some work" at "features/feature.feature:5"
    And the console should show the same rows as the csv file

  Scenario: Count and average the runs of each step
    Given I have the feature:
      """
      Feature: Steps that run more than once
      Scenario: First
        Given I am a developer
        When I have a step which runs for "0.2" s
      Scenario: Second
        Given I am a developer
        When I have a step which runs for "0.2" s
      Scenario: Third
        Given I am a developer
      """
    And I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'csv'],
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then the csv file should have the columns:
      | Average execution Time |
      | Called count           |
      | Total Cost             |
      | Step name              |
      | Max execution time     |
      | Standard deviation     |
      | Slowest at             |
    And the csv file should show the step "I am a developer" called 3 times
    And the csv file should show the step 'I have a step which runs for "0.2" s' called 2 times
    And the csv file should show an average between 0.2 and 0.35 seconds for the step 'I have a step which runs for "0.2" s'
    And the csv file should show a total cost of the average times the called count for each step
    And the console should show the same rows as the csv file
    And the console should show a total of 5 step executions taking at least 0.4 seconds

  Scenario: Reject unknown output types
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'xml'],
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then Behat should fail
    And I should see the message "Invalid output types: xml. Allowed types: console,csv"

  Scenario: Count only the steps that ran
    Given I have the feature:
      """
      Feature: Steps that don't run
      Scenario: Runs
        Given I have a step which runs for "0.3" s
      Scenario: Skipped after a failure
        Given I fail
        And I have a step which runs for "0.3" s
      Scenario: Skipped after an undefined step
        Given I am not defined
        And I have a step which runs for "0.3" s
      """
    And I have the context:
      """
      <?php
      use Behat\Behat\Context\Context;
      use Behat\Step\Given;
      class FeatureContext implements Context
      {
          #[Given('I have a step which runs for :time s')]
          function iHaveAStepWhichRunsFor($time)
          {
              usleep((int) ((float) $time * 1000000));
          }
          #[Given('I fail')]
          function iFail()
          {
              throw new RuntimeException('This step fails');
          }
      }
      """
    And I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'csv'],
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then the csv file should show the step 'I have a step which runs for "0.3" s' called 1 times
    And the csv file should show an average between 0.3 and 0.45 seconds for the step 'I have a step which runs for "0.3" s'
    And the csv file should show the step "I fail" called 1 times
    And the csv file should not contain the step "I am not defined"

  Scenario: No step times on a dry run
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'csv'],
          ]))
      );
      """
    When I run Behat with "--log-step-times --dry-run" parameter
    Then I should not see any step times

  Scenario: Step hooks don't count as step time
    Given I have the feature:
      """
      Feature: Slow hooks
      Scenario:
        Given I have a step which runs for "0.1" s
      """
    And I have the context:
      """
      <?php
      use Behat\Behat\Context\Context;
      use Behat\Hook\AfterStep;
      use Behat\Hook\BeforeStep;
      use Behat\Step\Given;
      class FeatureContext implements Context
      {
          #[BeforeStep]
          function slowBeforeStepHook()
          {
              usleep(200000);
          }
          #[AfterStep]
          function slowAfterStepHook()
          {
              usleep(200000);
          }
          #[Given('I have a step which runs for :time s')]
          function iHaveAStepWhichRunsFor($time)
          {
              usleep((int) ((float) $time * 1000000));
          }
      }
      """
    And I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'csv'],
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then the csv file should show an average between 0.1 and 0.25 seconds for the step 'I have a step which runs for "0.1" s'

  Scenario: List the steps that took the most time first, with times in seconds with 5 decimals
    Given I have the configuration:
      """
      <?php
      use Behat\Config\Config;
      use Behat\Config\Extension;
      use Behat\Config\Profile;
      use Bex\Behat\StepTimeLoggerExtension\ServiceContainer\StepTimeLoggerExtension;
      return (new Config())->withProfile(
          (new Profile('default'))->withExtension(new Extension(StepTimeLoggerExtension::class, [
              'output' => ['console', 'csv'],
          ]))
      );
      """
    When I run Behat with "--log-step-times" parameter
    Then the csv file should list the steps by total cost, highest first
    And the csv file should show the times in seconds with 5 decimals
    And the console should show the same rows as the csv file
