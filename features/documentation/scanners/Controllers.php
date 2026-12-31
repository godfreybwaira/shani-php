<?php

/**
 * Description of Controllers
 * @author goddy
 *
 * @since Jul 29, 2025 at 11:19:59 AM
 */

namespace features\documentation\scanners {

    use features\console\helpers\ControllerName;
    use features\documentation\Generator;

    final class Controllers implements \JsonSerializable
    {

        private readonly string $requestMethod;
        private readonly string $path, $name, $module;
        private readonly ?string $details;
        private array $endpoints = [];

        /**
         * Scan for controllers in a module
         * @param string $moduleName Module name
         * @param string $controllerPath Controller file path
         */
        public function __construct(string $moduleName, string $controllerPath)
        {
            $class = str_replace('/', '\\', $controllerPath);
            $reflection = new \ReflectionClass(substr($class, 0, strpos($class, '.')));
            $this->module = $moduleName;
            $this->name = $reflection->getShortName();
            $this->path = str_replace('\\', '.', $reflection->getNamespaceName());

            $this->requestMethod = ControllerName::create(basename($controllerPath, '.php'))->requestMethod;
            $comment = $reflection->getDocComment();
            $this->details = !empty($comment) ? Generator::cleanComment($comment) : null;

            $this->collectEndpoints($reflection->getMethods(\ReflectionMethod::IS_PUBLIC));
        }

        private function collectEndpoints(array $methods): void
        {
            foreach ($methods as $method) {
                if (substr($method->getShortName(), 0, 2) !== '__') {
                    $this->endpoints[] = new Endpoints($this->requestMethod, $this->module, $method);
                }
            }
        }

        public function getRequestMethod(): string
        {
            return $this->requestMethod;
        }

        public function getEndpoints(): array
        {
            return $this->endpoints;
        }

        #[\Override]
        public function jsonSerialize(): array
        {
            return [
                'details' => $this->details,
                'path' => $this->path,
                'name' => $this->name,
                'method' => $this->requestMethod,
                'endpoints' => $this->endpoints
            ];
        }
    }

}
