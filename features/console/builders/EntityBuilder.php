<?php

/**
 * Description of EntityBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 7:56:24 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\helpers\ResourceName;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;

    final class EntityBuilder implements LightBuilderInterface
    {

        public const SUFFIX = 'Entity';
        public const ENTITY_DIR = '/data/entities';
        public const VALUES_DIR = '/data/values';

        private readonly string $location;
        private readonly string $directory;
        private readonly string $entityName;
        private readonly string $namespace;
        private readonly ProjectModuleBuilder $module;
        private readonly DtoBuilder $dto;

        public function __construct(ProjectModuleBuilder $module, string $entityName)
        {
            $this->module = $module;
            $resource = ResourceName::create($entityName, self::SUFFIX);
            $this->entityName = $resource->longName;
            $this->namespace = str_replace('/', '\\', $module->getNamespace() . self::ENTITY_DIR);
            $this->directory = $module->getEntityDirectory();
            $this->location = $this->directory . DIRECTORY_SEPARATOR . $this->entityName . '.php';
            $this->dto = new DtoBuilder($module, $resource->shortName);
        }

        #[\Override]
        public function build(\Closure $progressTracker): void
        {
            if (!$this->module->exists()) {
                throw new \RuntimeException('Could not create Entity "' . $this->entityName . '", module "' . $this->module->getName() . '" does not exists.');
            }
            if ($this->exists()) {
                throw new \RuntimeException('Entity "' . $this->entityName . '" already exists.');
            }
            if (!is_dir($this->directory)) {
                mkdir($this->directory, LocalStorage::FILE_MODE, true);
            }
            $search = ['{namespace}', '{class_name}'];
            $replace = [$this->namespace, $this->entityName];
            $content = str_replace($search, $replace, file_get_contents(CommandContract::ASSETS . '/entity.txt'));
            $valuePath = $this->module->getValuesDirectory();
            if (!is_dir($valuePath)) {
                mkdir($valuePath, LocalStorage::FILE_MODE, true);
            }
            $intext = 'Creating entity: ' . $this->entityName;
            $outtext = file_put_contents($this->location, $content) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            $this->dto->build($progressTracker);
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Entity "' . $this->entityName . '" does not exists.', 'Failed'));
                return false;
            }
            $this->dto->delete($progressTracker);
            $result = unlink($this->location) !== false;
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Deleting entity: ' . $this->entityName, $outtext));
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
            return $this->entityName;
        }

        public function getDirectory(): string
        {
            return $this->directory;
        }

        public function getNamespace(): string
        {
            return $this->namespace;
        }

        public function getModule(): ProjectModuleBuilder
        {
            return $this->module;
        }

        public function getProject(): ProjectBuilder
        {
            return $this->module->getProject();
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }
    }

}
