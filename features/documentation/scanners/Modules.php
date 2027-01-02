<?php

/**
 * Description of Modules
 * @author goddy
 *
 * @since Jul 29, 2025 at 2:22:42 PM
 */

namespace features\documentation\scanners {

    final class Modules implements \JsonSerializable
    {

        private array $controllers = [];
        private readonly string $moduleName;

        /**
         * Generate module documentation
         * @param string $moduleName Name of the module to document
         * @param string $controllerPath Path to a module controllers
         */
        public function __construct(string $moduleName, string $controllerPath)
        {
            $this->moduleName = $moduleName;
            $controllers = glob($controllerPath . DIRECTORY_SEPARATOR . '*.php');
            foreach ($controllers as $file) {
                $this->controllers[] = new Controllers($this->moduleName, substr($file, strlen(SHANI_SERVER_ROOT)));
            }
        }

        public function getClassList(): array
        {
            return $this->controllers;
        }

        public static function scan(string $modulesRootPath, array $exclusion = []): array
        {
            $folders = [];
            $modules = array_diff(scandir($modulesRootPath), ['.', '..']);
            foreach ($modules as $module) {
                $path = $modulesRootPath . '/' . $module;
                if (!in_array($module, $exclusion) && is_dir($path)) {
                    $folders[] = $path;
                }
            }
            return $folders;
        }

        #[\Override]
        public function jsonSerialize(): array
        {
            return [
                'moduleName' => $this->moduleName,
                'controllers' => $this->controllers
            ];
        }
    }

}
