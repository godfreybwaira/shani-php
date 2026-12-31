<?php

/**
 * Description of ProjectSettingsBuilder
 * @author goddy
 *
 * @since v1.0: Dec 28, 2026 at 12:28:46 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;

    final class ProjectSettingsBuilder implements LightBuilderInterface
    {

        private readonly ProjectVersionBuilder $version;
        private readonly string $location;
        private readonly string $directory;
        private readonly string $namespace;

        public function __construct(ProjectVersionBuilder $version)
        {
            $this->version = $version;
            $this->directory = $version->getLocation() . DIRECTORY_SEPARATOR . ProjectConfigBuilder::CONFIG_DIR;
            $this->location = $this->directory . DIRECTORY_SEPARATOR . $this->getName() . '.php';
            $this->namespace = $version->getNamespace() . '\\' . ProjectConfigBuilder::CONFIG_DIR;
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->exists()) {
                throw new \RuntimeException('Class file "' . $this->getName() . '" already exists');
            }
            if (!is_dir($this->directory)) {
                mkdir($this->directory, LocalStorage::FILE_MODE, true);
            }
            $mw = $this->version->getMiddlewareBuilder();
            $search = [
                '{namespace}', '{home_path}', '{file_name}', '{middleware_name}', '{middleware_ns}'
            ];
            $replace = [
                $this->namespace, ProjectVersionBuilder::getDefaultModuleName()->pathName,
                $this->getName(), $mw->getName(), $mw->getNamespace()
            ];
            $settingTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . 'settings.txt';
            $settingContent = str_replace($search, $replace, file_get_contents($settingTemplate));
            $outtext = file_put_contents($this->location, $settingContent) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Creating setting class: ' . $this->getName(), $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Class file "' . $this->getName() . '" does not exists', 'Failed'));
                return false;
            }
            $result = unlink($this->location);
            $intext = 'Deleting class file: ' . $this->getName();
            $progressTracker(Formatter::formatSentence($intext, $result ? 'Success' : 'Failed'));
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
            return 'Settings';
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
    }

}
