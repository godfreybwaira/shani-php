<?php

/**
 * Description of CustomCommandBuilder
 * @author goddy
 *
 * @since v1.0: Dec 28, 2026 at 1:44:37 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;

    final class CustomCommandBuilder implements LightBuilderInterface
    {

        public const BASE_DIR = 'commands';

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
            $testTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . 'command.txt';
            $search = ['{namespace}', '{class_name}'];
            $replace = [$this->namespace, $filename];
            $testContent = str_replace($search, $replace, file_get_contents($testTemplate));

            $outtext = file_put_contents($this->location, $testContent) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Creating command class: ' . $filename, $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Command "' . $this->getName() . '" does not exists.', 'Failed'));
                return false;
            }
            $result = unlink($this->location) !== false;
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Deleting command: ' . $this->getName(), $outtext));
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
            return 'CustomCommands';
        }

        public function getNamespace(): string
        {
            return $this->namespace;
        }

        public function getProject(): ProjectBuilder
        {
            return $this->version->getProject();
        }

        public function getDirectory(): string
        {
            return $this->directory;
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }
    }

}
