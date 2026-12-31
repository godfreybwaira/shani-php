<?php

/**
 * Description of ProjectModuleBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\commands\controller\CreateControllerCommand;
    use features\console\helpers\ControllerName;
    use features\console\helpers\Formatter;
    use features\console\helpers\ModuleName;
    use features\console\printer\ConsoleIO;
    use features\documentation\scanners\Modules;
    use features\storage\LocalStorage;
    use features\utils\Directory;

    final class ProjectModuleBuilder implements LightBuilderInterface
    {

        public const DIR = '/modules';

        private readonly ProjectVersionBuilder $version;
        private readonly ServiceBuilder $service;
        private readonly EntityBuilder $entity;
        private array $controllers;
        private readonly string $namespace;
        private readonly string $location;
        private readonly string $directory;
        private readonly ModuleName $moduleName;

        public function __construct(ProjectVersionBuilder $version, ModuleName $moduleName)
        {

            $this->version = $version;
            $this->moduleName = $moduleName;
            $this->namespace = $version->getNamespace() . str_replace('/', '\\', self::DIR . '\\' . $moduleName->directoryName);
            $this->directory = $version->getLocation() . self::DIR;
            $this->location = $this->directory . DIRECTORY_SEPARATOR . $moduleName->directoryName;
            //////////////////////
            foreach (CreateControllerCommand::DEFAULT_METHODS as $method) {
                $this->controllers[] = new ControllerBuilder($this, $method);
            }
            $this->service = new ServiceBuilder($this, $moduleName->className);
            $this->entity = new EntityBuilder($this, $moduleName->className);
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->exists()) {
                throw new \RuntimeException('Module "' . $this->moduleName->originalValue . '" already exists.');
            }
            $intext = 'Creating module directory: ' . $this->moduleName->directoryName;
            $outtext = mkdir($this->location, LocalStorage::FILE_MODE, true) ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            ///////////////////
            foreach ($this->controllers as $controller) {
                $controller->build($progressTracker);
            }
            $this->service->build($progressTracker);
            $this->entity->build($progressTracker);
            $assets = new ModuleStaticAssetsBuilder($this);
            $assets->build($progressTracker);
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Module "' . $this->moduleName->originalValue . '" does not exists.', 'Failed'));
                return false;
            }
            foreach ($this->controllers as $controller) {
                $controller->delete($progressTracker);
            }
            $this->service->delete($progressTracker);
            $this->entity->delete($progressTracker);
            ///////////////////
            $intext = 'Deleting module: ' . $this->moduleName->originalValue;
            $result = Directory::delete($this->location);
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            return $result;
        }

        public function getRoutes(): \Generator
        {
            if (!$this->exists()) {
                throw new \InvalidArgumentException('Module "' . $this->moduleName->originalValue . '" does not exists.');
            }
            $module = new Modules($this->moduleName->directoryName, $this->getControllerDirectory());
            $classLists = $module->getClassList();
            $host = 'http://' . $this->getProject()->getVirtualHost()->getName();
            foreach ($classLists as $controller) {
                $endpoints = $controller->getEndpoints();
                foreach ($endpoints as $endpoint) {
                    yield $host . $endpoint->getTarget() => strtoupper($controller->getRequestMethod());
                }
            }
        }

        public function getProjectVersion(): ProjectVersionBuilder
        {
            return $this->version;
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
            return $this->moduleName->originalValue;
        }

        public function getProject(): ProjectBuilder
        {
            return $this->version->getProject();
        }

        public function getNamespace(): string
        {
            return $this->namespace;
        }

        public function getControllerDirectory(): string
        {
            return $this->location . ControllerBuilder::DIR;
        }

        public function getServiceDirectory(): string
        {
            return $this->location . ServiceBuilder::DIR;
        }

        public function getEntityDirectory(): string
        {
            return $this->location . EntityBuilder::ENTITY_DIR;
        }

        public function getDtoDirectory(): string
        {
            return $this->location . DtoBuilder::DIR;
        }

        public function getViewDirectory(): string
        {
            return $this->location . ModuleStaticAssetsBuilder::VIEW_DIR;
        }

        public function getLanguageDirectory(): string
        {
            return $this->location . ModuleStaticAssetsBuilder::LANG_DIR;
        }

        public function getValuesDirectory(): string
        {
            return $this->location . EntityBuilder::VALUES_DIR;
        }

        public function getModuleName(): ModuleName
        {
            return $this->moduleName;
        }

        public function getControllers(): \Generator
        {
            $controllers = array_diff(scandir($this->getControllerDirectory()), ['.', '..']);
            foreach ($controllers as $name) {
                yield new ControllerBuilder($this, ControllerName::create(basename($name, '.php'))->requestMethod);
            }
        }

        public function getServices(): \Generator
        {
            $services = array_diff(scandir($this->getServiceDirectory()), ['.', '..']);
            foreach ($services as $name) {
                yield new ServiceBuilder($this, basename($name, '.php'));
            }
        }

        public function getEntities(): \Generator
        {
            $entities = array_diff(scandir($this->getEntityDirectory()), ['.', '..']);
            foreach ($entities as $name) {
                yield new EntityBuilder($this, basename($name, '.php'));
            }
        }

        public function getDtos(): \Generator
        {
            $dtos = array_diff(scandir($this->getDtoDirectory()), ['.', '..']);
            foreach ($dtos as $name) {
                yield new DtoBuilder($this, basename($name, '.php'));
            }
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }

        public function getDirectory(): string
        {
            return $this->directory;
        }
    }

}
