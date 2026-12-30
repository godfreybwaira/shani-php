<?php

/**
 * Description of ModuleBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\commands\controller\CreateControllerCommand;
    use features\console\helpers\Formatter;
    use features\console\helpers\ModuleName;
    use features\console\printer\ConsoleIO;
    use features\documentation\scanners\Modules;
    use features\storage\LocalStorage;
    use shani\config\PathConfig;

    final class ModuleBuilder implements LightBuilderInterface
    {

        private readonly ProjectVersionBuilder $version;
        public readonly string $namespace;
        public readonly ModuleName $moduleName;
        public readonly string $rootPath;
        public readonly string $controllerPath;
        public readonly PathConfig $config;

        public function __construct(ModuleName $moduleName, ProjectVersionBuilder $version)
        {

        }

        public function locate(): void
        {
            if ($this->resourceExists()) {
                ConsoleIO::output($this->rootPath);
            }
        }

        #[\Override]
        public function build(\Closure $progressTracker): self
        {
            if (!$this->version->resourceExists()) {
                $text = 'Could not create module "' . $this->moduleName->originalValue . '", project version "';
                $text .= $this->version->versionNumber . '" does not exists.';
                throw new \RuntimeException($text);
            }
            if (!$this->resourceExists()) {
                $intext = 'Creating module directory "' . $this->moduleName->directoryName . '"';
                $outtext = mkdir($this->rootPath, LocalStorage::FILE_MODE, true) ? 'Success' : 'Failed';
                $progressTracker(Formatter::formatSentence($intext, $outtext));
            }
            $controller = new ControllerBuilder($this, CreateControllerCommand::DEFAULT_METHODS);
            $controller->build($progressTracker);

            $service = new ServiceBuilder($this);
            $service->build($progressTracker);

            $entity = new EntityBuilder($this);
            $entity->build($progressTracker);

            return $this;
        }

        #[\Override]
        public function resourceExists(): bool
        {
            return is_dir($this->rootPath);
        }

        public function getControllers(): \Generator
        {
            if (!is_dir($this->controllerPath)) {
                throw new \InvalidArgumentException('No controller available for "' . $this->moduleName->originalValue . '" module');
            }
            $files = array_diff(scandir($this->controllerPath), ['.', '..']);
            foreach ($files as $file) {
                yield basename($file, '.php');
            }
        }

        public static function fromModuleName(ModuleName $moduleName, string $projectName, string $versionNumber): ModuleBuilder
        {
            $version = ProjectVersionBuilder::fromProjectName($projectName, $versionNumber);
            return new ModuleBuilder($moduleName, $version);
        }
    }

}
