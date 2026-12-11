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
    use features\test\TestRunnerInterface;
    use features\utils\Directory;
    use InvalidArgumentException;
    use Override;
    use RuntimeException;
    use shani\config\PathConfig;
    use shani\launcher\Framework;

    final class ProjectVersionBuilder implements LightBuilderInterface
    {

        private const CONFIG_DIR = 'config';
        private const AUTH_DIR = self::CONFIG_DIR . '/auth';
        private const CONFIG_FILE = 'config.yml';
        private const TEST_DIR = 'tests';
        private const COMMAND_DIR = 'commands';
        private const MIDDLEWARE_DIR = 'middlewares';
        private const MIDDLEWARE_NAME = 'CustomMiddlewareHandler';
        public const DEFAULT_MODULE = 'users';

        public readonly VirtualHostBuilder $vhost;
        public readonly string $namespace;
        public readonly string $versionNumber;
        private readonly PathConfig $config;
        private readonly ModuleName $defaultModule;
        private readonly string $rootPath;
        private readonly string $configFilepath;

        public function __construct(VirtualHostBuilder $vhost, string $versionNumber)
        {
            $this->vhost = $vhost;
            $this->versionNumber = $versionNumber;
            $this->rootPath = $vhost->metadata->projectDirectory . DIRECTORY_SEPARATOR . $versionNumber;
            $this->namespace = str_replace('/', '\\', trim(substr($this->rootPath, strlen(SHANI_SERVER_ROOT)), DIRECTORY_SEPARATOR));
            $this->configFilepath = $this->vhost->metadata->hostDirectory . DIRECTORY_SEPARATOR . $this->versionNumber . '-' . self::CONFIG_FILE;

            $this->defaultModule = ModuleName::create('users');
        }

        public function registerVersion(\Closure $progressTracker): void
        {
            if ($this->configExists()) {
                throw new RuntimeException('Project version "' . $this->versionNumber . '" already registered.');
            }

            $versionTemplate = file_get_contents(CommandContract::ASSETS . '/version.yml');
            $search = ['{version_number}', '{version_name}', '{config_file}'];
            $replace = [$this->versionNumber, $this->versionNumber, basename($this->configFilepath)];
            $versionContent = str_replace($search, $replace, $versionTemplate);

            $placeholder = '####v1#';
            $hostTemplate = file_get_contents($this->vhost->metadata->hostPath);
            $hostContent = str_replace($placeholder, $versionContent . PHP_EOL . $placeholder, $hostTemplate);

            if (file_put_contents($this->vhost->metadata->hostPath, $hostContent) === false) {
                throw new RuntimeException('Project version "' . $this->versionNumber . '" could not be created.');
            }
            $this->createConfigFile($progressTracker);
        }

        private function createTestFile(\Closure $progressTracker): void
        {
            $filename = 'TestRunner';
            $testDirectory = $this->rootPath . DIRECTORY_SEPARATOR . self::TEST_DIR;
            $filepath = $testDirectory . DIRECTORY_SEPARATOR . $filename . '.php';

            if (!is_file($filepath)) {
                $testTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . 'test.txt';
                $search = ['{namespace}', '{test_dir}', '{class_name}'];
                $replace = [$this->namespace, self::TEST_DIR, $filename];
                $testContent = str_replace($search, $replace, file_get_contents($testTemplate));

                if (!is_dir($testDirectory)) {
                    mkdir($testDirectory, LocalStorage::FILE_MODE, true);
                }

                $outtext = file_put_contents($filepath, $testContent) !== false ? 'Success' : 'Failed';
                $progressTracker(Formatter::formatSentence('Creating test class: ' . $filename, $outtext));
            }
        }

        private function createCustomCommandFile(\Closure $progressTracker): void
        {
            $filename = 'CustomCommands';
            $testDirectory = $this->rootPath . DIRECTORY_SEPARATOR . self::COMMAND_DIR;
            $filepath = $testDirectory . DIRECTORY_SEPARATOR . $filename . '.php';

            if (!is_file($filepath)) {
                $testTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . 'command.txt';
                $search = ['{namespace}', '{command_dir}', '{class_name}'];
                $replace = [$this->namespace, self::COMMAND_DIR, $filename];
                $testContent = str_replace($search, $replace, file_get_contents($testTemplate));

                if (!is_dir($testDirectory)) {
                    mkdir($testDirectory, LocalStorage::FILE_MODE, true);
                }

                $outtext = file_put_contents($filepath, $testContent) !== false ? 'Success' : 'Failed';
                $progressTracker(Formatter::formatSentence('Creating command class: ' . $filename, $outtext));
            }
        }

        private function createMiddlewareHandler(\Closure $progressTracker): void
        {
            $testDirectory = $this->rootPath . DIRECTORY_SEPARATOR . self::MIDDLEWARE_DIR;
            $filepath = $testDirectory . DIRECTORY_SEPARATOR . self::MIDDLEWARE_NAME . '.php';

            if (!is_file($filepath)) {
                $testTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . 'mw.txt';
                $search = ['{namespace}', '{middleware_dir}', '{middleware_name}'];
                $replace = [$this->namespace, self::MIDDLEWARE_DIR, self::MIDDLEWARE_NAME];
                $testContent = str_replace($search, $replace, file_get_contents($testTemplate));

                if (!is_dir($testDirectory)) {
                    mkdir($testDirectory, LocalStorage::FILE_MODE, true);
                }

                $outtext = file_put_contents($filepath, $testContent) !== false ? 'Success' : 'Failed';
                $progressTracker(Formatter::formatSentence('Creating middleware: ' . self::MIDDLEWARE_NAME, $outtext));
            }
        }

        public function createAuthenticator(string $filename, string $className): ?string
        {
            $authDirectory = $this->rootPath . DIRECTORY_SEPARATOR . self::AUTH_DIR;
            $filepath = $authDirectory . DIRECTORY_SEPARATOR . $className . '.php';
            $shortPath = substr($filepath, strlen(Framework::DIR_APPS) + 1);

            if (is_file($filepath)) {
                throw new \RuntimeException('File "' . $shortPath . '" exists. Nothing was done');
            }
            $testTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . $filename;
            $search = ['{namespace}', '{class_name}', '{auth_dir}'];
            $replace = [$this->namespace, $className, str_replace('/', '\\', self::AUTH_DIR)];
            $testContent = str_replace($search, $replace, file_get_contents($testTemplate));

            if (!is_dir($authDirectory)) {
                mkdir($authDirectory, LocalStorage::FILE_MODE, true);
            }
            if (file_put_contents($filepath, $testContent) !== false) {
                return $shortPath;
            }
            return null;
        }

        private function createConfigFile(\Closure $progressTracker): void
        {
            if (!$this->configExists()) {
                $template = CommandContract::ASSETS . DIRECTORY_SEPARATOR . self::CONFIG_FILE;
                $search = [
                    '{namespace}', '{config_dir}', '{test_dir}', '{command_dir}',
                    '{profile_path}'
                ];
                $replace = [
                    $this->namespace, self::CONFIG_DIR, self::TEST_DIR, self::COMMAND_DIR,
                    str_replace('\\', DIRECTORY_SEPARATOR, $this->namespace) . DIRECTORY_SEPARATOR .
                    self::CONFIG_DIR . DIRECTORY_SEPARATOR . 'profiles'
                ];
                $templateContent = str_replace($search, $replace, file_get_contents($template));

                if (!is_dir($this->vhost->metadata->hostDirectory)) {
                    mkdir($this->vhost->metadata->hostDirectory, LocalStorage::FILE_MODE, true);
                }

                $outtext = file_put_contents($this->configFilepath, $templateContent) !== false ? 'Success' : 'Failed';
                $progressTracker(Formatter::formatSentence('Creating configuration file: ' . basename($this->configFilepath), $outtext));
            }
        }

        private function prepareSettings(\Closure $progressTracker): void
        {
            $filename = 'Settings';
            $configDirectory = $this->rootPath . DIRECTORY_SEPARATOR . self::CONFIG_DIR;
            $filepath = $configDirectory . DIRECTORY_SEPARATOR . $filename . '.php';

            if (!is_file($filepath)) {

                $settingTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . 'settings.txt';
                $search = [
                    '{namespace}', '{config_dir}', '{home_path}', '{file_name}',
                    '{default_module}', '{middleware_name}', '{middleware_dir}'
                ];
                $replace = [
                    $this->namespace, self::CONFIG_DIR, $this->defaultModule->pathName,
                    $filename, self::DEFAULT_MODULE, self::MIDDLEWARE_NAME, self::MIDDLEWARE_DIR
                ];
                $settingContent = str_replace($search, $replace, file_get_contents($settingTemplate));

                if (!is_dir($configDirectory)) {
                    mkdir($configDirectory, LocalStorage::FILE_MODE, true);
                }

                $outtext = file_put_contents($filepath, $settingContent) !== false ? 'Success' : 'Failed';
                $progressTracker(Formatter::formatSentence('Creating setting class: ' . $filename, $outtext));
            }
        }

        #[Override]
        public function build(\Closure $progressTracker): self
        {
            if ($this->resourceExists()) {
                throw new RuntimeException('Project version "' . $this->versionNumber . '" already exists');
            }
            $this->registerVersion($progressTracker);
            $this->prepareSettings($progressTracker);
            $this->createTestFile($progressTracker);
            $this->createMiddlewareHandler($progressTracker);
            $this->createCustomCommandFile($progressTracker);

            $module = new ModuleBuilder($this->defaultModule, $this);
            $module->build($progressTracker);
            return $this;
        }

        #[Override]
        public function resourceExists(): bool
        {
            return is_dir($this->rootPath);
        }

        public function locate(): void
        {
            if ($this->resourceExists()) {
                ConsoleIO::output($this->rootPath);
            }
        }

        public function delete(\Closure $progressTracker): void
        {
            if (!$this->resourceExists()) {
                throw new InvalidArgumentException('Project version "' . $this->versionNumber . '" does not exists.');
            }
            $intext = 'Deleting project version "' . $this->versionNumber . '"';
            $outtext = Directory::delete($this->rootPath) ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            if ($this->configExists()) {
                $outtext = unlink($this->configFilepath) ? 'Success' : 'Failed';
                $intext = 'Deleting configuration file "' . basename($this->configFilepath) . '"';
                $progressTracker(Formatter::formatSentence($intext, $outtext));
            }
        }

        public function configExists(): bool
        {
            return is_file($this->configFilepath);
        }

        public static function fromProjectName(string $projectName, string $versionNumber): ProjectVersionBuilder
        {
            $project = ProjectBuilder::fromName($projectName);
            return new ProjectVersionBuilder($project->vhost, $versionNumber);
        }

        public function getPathConfig(): PathConfig
        {
            if (!isset($this->config)) {
                $this->config = new PathConfig($this->vhost->getConfigurations(), $this->versionNumber, $this->defaultModule->pathName);
            }
            return $this->config;
        }

        public function getModules(): \Generator
        {
            if (!$this->resourceExists()) {
                throw new InvalidArgumentException('No module found for version "' . $this->versionNumber . '"');
            }
            $config = $this->getPathConfig();
            $folders = array_diff(scandir($this->rootPath . $config->modules), ['.', '..']);
            foreach ($folders as $moduleName) {
                yield new ModuleBuilder(ModuleName::create($moduleName), $this);
            }
        }

        public function runTest(): bool
        {
            $filename = $this->vhost->getConfigurations()->getConfigFileName($this->versionNumber);
            $filePath = $this->vhost->metadata->hostDirectory . DIRECTORY_SEPARATOR . $filename;
            if (!is_file($filePath)) {
                throw new RuntimeException('Test could not start because Test runner file could not be not found.');
            }
            $config = yaml_parse_file($filePath);
            if (empty($config['test_class'])) {
                throw new RuntimeException('Your project version does not support test.');
            }
            $test = new $config['test_class']();
            if ($test instanceof TestRunnerInterface) {
                $test->beforeTest();
                $result = $test->runTest();
                $test->afterTest($result);
                return $result->getResult();
            }
            throw new RuntimeException($config['test_class'] . ' must implements ' . TestRunnerInterface::class);
        }

        public function stop(\Closure $progressTracker): void
        {
            $resultText = $this->changeStatus(false) ? 'Success' : 'Failed';
            $intext = 'Stopping the application "' . $this->versionNumber . '"';
            $progressTracker(Formatter::formatSentence($intext, $resultText));
        }

        public function start(\Closure $progressTracker): void
        {
            $resultText = $this->changeStatus(true) ? 'Success' : 'Failed';
            $intext = 'Starting the application "' . $this->versionNumber . '"';
            $progressTracker(Formatter::formatSentence($intext, $resultText));
        }

        private function changeStatus(bool $running): bool
        {
            $newStatus = $running ? 'true' : 'false';
            $oldStatus = $running ? 'false' : 'true';
            $oldContent = file_get_contents($this->configFilepath);
            $newContent = str_replace('running: ' . $oldStatus, 'running: ' . $newStatus, $oldContent);
            return file_put_contents($this->configFilepath, $newContent) !== false;
        }

        public function callUserCommand(string $label, array $args): bool
        {
            $filename = $this->vhost->getConfigurations()->getConfigFileName($this->versionNumber);
            $filePath = $this->vhost->metadata->hostDirectory . DIRECTORY_SEPARATOR . $filename;
            if (!is_file($filePath)) {
                throw new RuntimeException('Could not call a custom command because the configuration file could not be found.');
            }
            $config = yaml_parse_file($filePath);
            if (empty($config['custom_command'])) {
                throw new RuntimeException('Your project version does not support custom command.');
            }
            $cmd = new $config['custom_command']();
            if ($cmd instanceof CustomCommandsInterface) {
                return $cmd->callCommand($label, ...$args);
            }
            throw new RuntimeException($config['custom_command'] . ' must implements ' . CustomCommandsInterface::class);
        }
    }

}
