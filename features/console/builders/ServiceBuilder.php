<?php

/**
 * Description of ServiceBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\helpers\ResourceName;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;

    final class ServiceBuilder implements LightBuilderInterface
    {

        public const DIR = '/logic/services';
        public const SUFFIX = 'Service';

        private readonly string $namespace;
        private readonly string $location;
        private readonly string $directory;
        private readonly ProjectModuleBuilder $module;
        private readonly string $serviceName;

        public function __construct(ProjectModuleBuilder $module, string $serviceName)
        {
            $this->module = $module;
            $this->serviceName = ResourceName::create($serviceName, self::SUFFIX)->longName;
            $this->namespace = str_replace('/', '\\', $module->getNamespace() . self::DIR);
            $this->directory = $module->getServiceDirectory();
            $this->location = $this->directory . DIRECTORY_SEPARATOR . $this->serviceName . '.php';
        }

        public function build(\Closure $progressTracker): void
        {
            if (!$this->module->exists()) {
                throw new \RuntimeException('Could not create Service class "' . $this->serviceName . '", module "' . $this->module->getName() . '" does not exists.');
            }
            if ($this->exists()) {
                throw new \RuntimeException('Service class "' . $this->serviceName . '" already exists.');
            }
            $search = ['{namespace}', '{class_name}'];
            $replace = [$this->namespace, $this->serviceName];
            if (!is_dir($this->directory)) {
                mkdir($this->directory, LocalStorage::FILE_MODE, true);
            }
            $content = str_replace($search, $replace, file_get_contents(CommandContract::ASSETS . '/class.txt'));
            $outtext = file_put_contents($this->location, $content) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Creating service class: ' . $this->serviceName, $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Service "' . $this->serviceName . '" does not exists.', 'Failed'));
                return false;
            }
            $result = unlink($this->location) !== false;
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Deleting service: ' . $this->serviceName, $outtext));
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
            return $this->serviceName;
        }

        public function getDirectory(): string
        {
            return $this->directory;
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
