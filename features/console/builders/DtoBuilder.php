<?php

/**
 * Description of DtoBuilder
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

    final class DtoBuilder implements LightBuilderInterface
    {

        public const SUFFIX = 'Dto';
        public const DIR = '/data/dto';

        private readonly string $namespace;
        private readonly string $location;
        private readonly string $directory;
        private readonly ProjectModuleBuilder $module;
        private readonly ResourceName $resource;
        private readonly string $dtoName;

        public function __construct(ProjectModuleBuilder $module, string $dtoName)
        {
            $this->module = $module;
            $this->resource = ResourceName::create($dtoName, self::SUFFIX);
            $this->dtoName = $this->resource->longName;
            $this->namespace = str_replace('/', '\\', $module->getNamespace() . self::DIR);
            $this->directory = $module->getDtoDirectory();
            $this->location = $this->directory . DIRECTORY_SEPARATOR . $this->dtoName . '.php';
        }

        #[\Override]
        public function build(\Closure $progressTracker): void
        {
            if (!$this->module->exists()) {
                throw new \RuntimeException('Could not create DTO "' . $this->dtoName . '", module "' . $this->module->getName() . '" does not exists.');
            }
            if ($this->exists()) {
                throw new \RuntimeException('DTO class "' . $this->dtoName . '" already exists.');
            }
            if (!is_dir($this->directory)) {
                mkdir($this->directory, LocalStorage::FILE_MODE, true);
            }

            $entity = new EntityBuilder($this->module, $this->resource->shortName);
            $search = ['{namespace}', '{dto_name}', '{entity_name}', '{entity_ns}'];
            $replace = [$this->namespace, $this->dtoName, $entity->getName(), $entity->getNamespace()];
            $content = str_replace($search, $replace, file_get_contents(CommandContract::ASSETS . '/dto.txt'));
            $outtext = file_put_contents($this->location, $content) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Creating DTO: ' . $this->dtoName, $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('DTO "' . $this->dtoName . '" does not exists.', 'Failed'));
                return false;
            }
            $result = unlink($this->location) !== false;
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Deleting DTO: ' . $this->dtoName, $outtext));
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
            return $this->dtoName;
        }

        public function getDirectory(): string
        {
            return $this->directory;
        }

        public function getNamespace(): string
        {
            return $this->namespace;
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
