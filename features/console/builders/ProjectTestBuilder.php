<?php

/**
 * Description of ProjectTestBuilder
 * @author goddy
 *
 * @since v1.0: Dec 28, 2026 at 1:44:37 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;
    use features\test\TestRunnerInterface;

    final class ProjectTestBuilder implements LightBuilderInterface
    {

        public const BASE_DIR = 'tests';

        private readonly ProjectVersionBuilder $version;
        private readonly string $location;
        private readonly string $directory;
        private readonly string $namespace;

        public function __construct(ProjectVersionBuilder $version)
        {
            $this->version = $version;
            $this->directory = $version->getLocation() . DIRECTORY_SEPARATOR . self::BASE_DIR;
            $this->location = $this->directory . DIRECTORY_SEPARATOR . $this->getName() . '.php';
            $this->namespace = $version->getNamespace() . '\\' . self::BASE_DIR;
        }

        public function build(\Closure $progressTracker): void
        {
            $filename = $this->getName();
            if ($this->exists()) {
                throw new \RuntimeException('File "' . $filename . '" already exists.');
            }
            if (!is_dir($this->directory)) {
                mkdir($this->directory, LocalStorage::FILE_MODE, true);
            }
            $testTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . 'test.txt';
            $search = ['{namespace}', '{class_name}'];
            $replace = [$this->namespace, $filename];
            $testContent = str_replace($search, $replace, file_get_contents($testTemplate));

            $outtext = file_put_contents($this->location, $testContent) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Creating test class: ' . $filename, $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Test class "' . $this->getName() . '" does not exists.', 'Failed'));
                return false;
            }
            $result = unlink($this->location) !== false;
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Deleting test class: ' . $this->getName(), $outtext));
            return $result;
        }

        public function exists(): bool
        {
            return is_file($this->location);
        }

        public function getLocation(): string
        {
            return $this->location;
        }

        public function getName(): string
        {
            return 'TestRunner';
        }

        public function getNamespace(): string
        {
            return $this->namespace;
        }

        public function getProject(): ProjectBuilder
        {
            return $this->version->getProject();
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }

        public function test(): bool
        {
            $builder = $this->version->getConfigBuilder();
            if (!$builder->exists()) {
                throw new RuntimeException('Test could not start because Test runner file could not be not found.');
            }
            $config = yaml_parse_file($builder->getLocation());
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
            throw new \RuntimeException($config['test_class'] . ' must implements ' . TestRunnerInterface::class);
        }
    }

}
