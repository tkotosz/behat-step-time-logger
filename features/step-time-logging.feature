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
