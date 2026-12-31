<?php

/**
 * Description of ProjectVersionBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\commands\CustomCommandsInterface;
    use features\console\helpers\Formatter;
    use features\console\helpers\ModuleName;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;
    use features\utils\Directory;

    final class ProjectVersionBuilder implements LightBuilderInterface
    {

        private readonly string $namespace;
        private readonly string $versionNumber;
        private readonly string $location;
        private readonly ProjectBuilder $project;
        private readonly CustomCommandBuilder $command;
        private readonly ProjectConfigBuilder $config;
        private readonly CustomMiddlewareBuilder $middleware;
        private readonly ProjectModuleBuilder $module;
        private readonly ProjectSettingsBuilder $settings;
        private readonly ProjectTestBuilder $test;

        public function __construct(ProjectBuilder $project, string $versionNumber)
        {
            $this->project = $project;
            $this->versionNumber = $versionNumber;
            $this->location = $project->getLocation() . DIRECTORY_SEPARATOR . $versionNumber;
            $this->namespace = str_replace('/', '\\', trim(substr($this->location, strlen(SHANI_SERVER_ROOT)), DIRECTORY_SEPARATOR));
            //////////////////////////
            $this->command = new CustomCommandBuilder($this);
            $this->config = new ProjectConfigBuilder($this);
            $this->middleware = new CustomMiddlewareBuilder($this);
            $this->test = new ProjectTestBuilder($this);
            $this->module = new ProjectModuleBuilder($this, self::getDefaultModuleName());
            $this->settings = new ProjectSettingsBuilder($this);
        }

        public function getCommandBuilder(): CustomCommandBuilder
        {
            return $this->command;
        }

        public function getConfigBuilder(): ProjectConfigBuilder
        {
            return $this->config;
        }

        public function getMiddlewareBuilder(): CustomMiddlewareBuilder
        {
            return $this->middleware;
        }

        public function getTestBuilder(): ProjectTestBuilder
        {
            return $this->test;
        }

        public function getModuleBuilder(): ProjectModuleBuilder
        {
            return $this->module;
        }

        public function getSettingBuilder(): ProjectSettingsBuilder
        {
            return $this->settings;
        }

        private function register(\Closure $progressTracker): void
        {
            if ($this->config->exists()) {
                throw new \RuntimeException('Project version "' . $this->getName() . '" already registered.');
            }
            $versionTemplate = file_get_contents(CommandContract::ASSETS . '/version.yml');
            $search = ['{version_number}', '{version_name}', '{config_file}'];
            $replace = [$this->versionNumber, $this->versionNumber, $this->config->getName()];
            $versionContent = str_replace($search, $replace, $versionTemplate);

            $hostFile = $this->project->getVirtualHost()->getLocation();
            $placeholder = '####v1#';
            $hostTemplate = file_get_contents($hostFile);
            $hostContent = str_replace($placeholder, $versionContent . PHP_EOL . $placeholder, $hostTemplate);

            if (file_put_contents($hostFile, $hostContent) === false) {
                throw new \RuntimeException('Project version "' . $this->versionNumber . '" could not be created.');
            }
            $this->config->build($progressTracker);
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->exists()) {
                throw new \RuntimeException('Project version "' . $this->versionNumber . '" already exists.');
            }
            $resultText = mkdir($this->location, LocalStorage::FILE_MODE, true) ? 'Success' : 'Failed';
            $intext = 'Creating Project version: ' . $this->versionNumber;
            $progressTracker(Formatter::formatSentence($intext, $resultText));
            ////////////////////
            $this->register($progressTracker);
            $this->command->build($progressTracker);
            $this->middleware->build($progressTracker);
            $this->settings->build($progressTracker);
            $this->module->build($progressTracker);
            $this->test->build($progressTracker);
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Project version "' . $this->versionNumber . '" does not exists.', 'Failed'));
                return false;
            }
            $this->command->delete($progressTracker);
            $this->config->delete($progressTracker);
            $this->middleware->delete($progressTracker);
            $this->settings->delete($progressTracker);
            $this->module->delete($progressTracker);
            $this->test->delete($progressTracker);
            $intext = 'Deleting project version:' . $this->versionNumber;
            $result = Directory::delete($this->location);
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            return $result;
        }

        public static function getDefaultModuleName(): ModuleName
        {
            return ModuleName::create('users');
        }

        public function exists(): bool
        {
            return is_dir($this->location);
        }

        public function getLocation(): string
        {
            return $this->location;
        }

        public function getName(): string
        {
            return $this->versionNumber;
        }

        public function getNamespace(): string
        {
            return $this->namespace;
        }

        public function getNamespaceAsPath(): string
        {
            return str_replace('\\', DIRECTORY_SEPARATOR, $this->namespace);
        }

        public function getProject(): ProjectBuilder
        {
            return $this->project;
        }

        public function getModules(): \Generator
        {
            $modules = array_diff(scandir($this->module->getDirectory()), ['.', '..']);
            foreach ($modules as $moduleName) {
                yield new ProjectModuleBuilder($this, ModuleName::create($moduleName));
            }
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }

        public function stop(\Closure $progressTracker): void
        {
            $resultText = $this->changeStatus(false) ? 'Success' : 'Failed';
            $intext = 'Stopping the application version: ' . $this->versionNumber;
            $progressTracker(Formatter::formatSentence($intext, $resultText));
        }

        public function start(\Closure $progressTracker): void
        {
            $resultText = $this->changeStatus(true) ? 'Success' : 'Failed';
            $intext = 'Starting the application version: ' . $this->versionNumber;
            $progressTracker(Formatter::formatSentence($intext, $resultText));
        }

        private function changeStatus(bool $running): bool
        {
            $newStatus = $running ? 'true' : 'false';
            $oldStatus = $running ? 'false' : 'true';
            $oldContent = file_get_contents($this->config->getLocation());
            $newContent = str_replace('running: ' . $oldStatus, 'running: ' . $newStatus, $oldContent);
            return file_put_contents($this->config->getLocation(), $newContent) !== false;
        }

        public function callUserCommand(string $label, array $args): bool
        {
            $command = new CustomCommandBuilder($this);
            if (!$command->exists()) {
                throw new \RuntimeException('Could not call a custom command because the configuration file could not be found.');
            }
            $host = $this->project->getVirtualHost();
            $filePath = $host->getConfigurations()->getConfigFileName($this->versionNumber);
            $config = yaml_parse_file($host->getDirectory() . DIRECTORY_SEPARATOR . $filePath);
            if (empty($config['custom_command'])) {
                throw new \RuntimeException('Your project version does not support custom command.');
            }
            $cmd = new $config['custom_command']();
            if ($cmd instanceof CustomCommandsInterface) {
                return $cmd->callCommand($label, ...$args);
            }
            throw new \RuntimeException($config['custom_command'] . ' must implements ' . CustomCommandsInterface::class);
        }
    }

}
