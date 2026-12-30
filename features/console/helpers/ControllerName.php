<?php

/**
 * Description of ControllerName
 * @author goddy
 *
 * @since v1.0: Dec 29, 2026 at 9:26:45 AM
 */

namespace features\console\helpers {

    use shani\utils\ShaniUtils;

    final class ControllerName
    {

        /**
         * Class-friendly version of the module name.
         * Converted to PascalCase.
         *
         * @var string
         */
        public readonly string $className;

        /**
         * HTTP request method associated with the controller
         * @var string
         */
        public readonly string $requestMethod;

        /**
         * The original raw value provided by the user.
         *
         * @var string
         */
        public readonly string $originalValue;

        /**
         * Value representation as a normal sentence
         * @var string
         */
        public readonly string $sentence;

        /**
         * Private constructor to enforce creation via factory method.
         *
         * @param string $value The raw module name input.
         *
         * @throws \InvalidArgumentException If the class name is invalid.
         */
        private function __construct(string $value)
        {
            $separator = ' ';
            $this->sentence = ShaniUtils::splitByCase($value, $separator);
            $parts = explode($separator, $this->sentence);
            if (count($parts) < 2) {
                throw new \InvalidArgumentException('Class name is too short or invalid.');
            }
            $this->originalValue = $value;
            $this->requestMethod = $parts[0];
            $this->className = substr($value, strlen($this->requestMethod));
        }

        public static function create(string $value): ControllerName
        {
            return new ControllerName($value);
        }
    }

}
