<?php

/**
 * Description of ControllerBuilder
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
    use shani\launcher\Framework;

    final class ControllerBuilder implements LightBuilderInterface
    {

        public const DIR = '/logic/controllers';

        private readonly string $namespace;
        private readonly string $directory;
        private readonly string $location;
        private readonly string $controllerName;
        private readonly string $requestMethod;
        private readonly ProjectModuleBuilder $module;

        public function __construct(ProjectModuleBuilder $module, string $requestMethod)
        {
            $this->module = $module;
            $this->requestMethod = ucfirst(strtolower($requestMethod));
            $this->directory = $module->getControllerDirectory();
            $this->controllerName = ResourceName::create($this->requestMethod, $module->getModuleName()->className)->longName;
            $this->location = $this->directory . DIRECTORY_SEPARATOR . $this->controllerName . '.php';
            $this->namespace = $module->getNamespace() . str_replace('/', '\\', self::DIR);
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->exists()) {
                throw new \RuntimeException('Controller "' . $this->controllerName . '" already exists.');
            }
            if (!is_dir($this->directory)) {
                mkdir($this->directory, LocalStorage::FILE_MODE, true);
            }
            $search = ['{namespace}', '{controller_name}', '{fn_name}', '{module_name}'];
            $replace = [$this->namespace, $this->controllerName, Framework::HOME_FUNCTION, $this->module->getModuleName()->className];
            ///////////////////////////////////////////
            $intext = 'Creating controller: ' . $this->controllerName;
            $filecontent = file_get_contents(CommandContract::ASSETS . '/controller.txt');
            $content = str_replace($search, $replace, $filecontent);
            $outtext = file_put_contents($this->location, $content) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Controller "' . $this->controllerName . '" does not exists.', 'Failed'));
                return false;
            }
            $result = unlink($this->location) !== false;
            $outtext = $result ? 'Success' : 'Failed';
            $intext = 'Deleting controller: ' . $this->controllerName;
            $progressTracker(Formatter::formatSentence($intext, $outtext));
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
            return $this->controllerName;
        }

        public function getNamespace(): string
        {
            return $this->namespace;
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

        public function getRequestMethod(): string
        {
            return $this->requestMethod;
        }
    }

}
