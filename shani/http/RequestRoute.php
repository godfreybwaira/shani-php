<?php

/**
 * Description of RequestRoute
 * @author coder
 *
 * @since Mar 6, 2025 at 11:50:18 AM
 */

namespace shani\http {

    use shani\launcher\Framework;
    use shani\utils\ShaniUtils;

    final class RequestRoute
    {

        /**
         * Request parameters
         * @var array
         */
        public readonly array $params;

        /**
         * Current application controller name
         * @var string
         */
        public readonly string $controller;

        /**
         * Current application module name
         * @var string
         */
        public readonly string $module;

        /**
         * Current application callback name
         * @var string
         */
        public readonly string $action;

        /**
         * Path extension e.g json, xml etc...
         * @var string|null
         */
        public readonly ?string $extension;

        /**
         * Unique dot separated path to a requested controller and method.
         * Example <code>get.users.profile</code> i.e <code>method.module.action</code>
         * @var string
         */
        public readonly string $dotPath;

        private function __construct(string $method, string $module, ?string $action, array $params = [], ?string $extension = null)
        {
            $this->params = $params;
            $this->extension = $extension;
            $this->module = str_replace('-', '_', $module);
            $reqMethod = strtolower($method !== 'head' ? $method : 'get');
            $this->action = ShaniUtils::kebab2camelCase($action ?? Framework::HOME_FUNCTION);
            $this->controller = ShaniUtils::kebab2PascalCase($reqMethod . '-' . $module);
            $this->dotPath = $reqMethod . '.' . $this->module . ($action !== null ? '.' . $action : null);
        }

        /**
         * Create a new Request Rout object from path while the query string is ignored.
         * Normally the path can be request URI or any other similar structure.
         * @param string $method HTTP request method
         * @param string $path Request URI path e.g /users/1/profile/2
         */
        public static function fromPath(string $method, string $path): self
        {
            $cleanPath = strtolower(trim($path, '/'));
            $idx = strpos($cleanPath, '?');
            if ($idx !== false) {
                $cleanPath = substr($cleanPath, 0, $idx);
            }
            $parts = explode('.', $cleanPath);
            $params = explode('/', $parts[0]);
            $action = $params[2] ?? null;
            $extension = $parts[1] ?? null;
            return new RequestRoute($method, $params[0], $action, $params, $extension);
        }

        /**
         * Create a new Request Rout object from given parameters.
         * @param string $method HTTP request method
         * @param string $moduleName Module name
         * @param string $functionName Function name
         */
        public static function fromValues(string $method, string $moduleName, string $functionName): RequestRoute
        {
            return new RequestRoute($method, $moduleName, $functionName);
        }
    }

}
