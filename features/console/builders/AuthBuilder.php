<?php

/**
 * Description of AuthBuilder
 * @author goddy
 *
 * @since v1.0: Aug 18, 2026 at 2:07:35 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\AuthType;
    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;
    use shani\launcher\Framework;

    final class AuthBuilder implements LightBuilderInterface
    {

        private const AUTH_DIR = 'auth';

        private readonly AuthType $type;
        private readonly string $location;
        private readonly string $namespace;
        private readonly string $className;
        private readonly ProjectVersionBuilder $version;

        public function __construct(ProjectVersionBuilder $version, AuthType $type)
        {
            $this->type = $type;
            $this->version = $version;
            $this->className = $this->getAuthenticationClass($type);
            $this->location = $version->getLocation() . DIRECTORY_SEPARATOR . ProjectConfigBuilder::CONFIG_DIR . DIRECTORY_SEPARATOR . self::AUTH_DIR;
            $this->namespace = $version->getNamespace() . str_replace('/', '\\', ProjectConfigBuilder::CONFIG_DIR . '\\' . self::AUTH_DIR);
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->type === AuthType::AUTH_ALL) {
                $this->createAllAuthTypes($progressTracker);
            } else {
                $path = $this->createAuthMethod($this->type);
                if ($path === null) {
                    throw new \RuntimeException('Authentication type "' . $this->type->value . '" could not be created. Check if it exists.');
                }
                $progressTracker(Formatter::formatSentence('Creating class "' . basename($path) . '"', 'Success'));
            }
        }

        private function createAllAuthTypes(\Closure $progressTracker): void
        {
            array_map(function (AuthType $type)use (&$progressTracker) {
                if ($type === AuthType::AUTH_ALL) {
                    return;
                }
                $path = $this->createAuthMethod($type);
                if ($path === null) {
                    $progressTracker(Formatter::formatSentence('Creating Authentication type "' . $type->value . '"', 'Failed'));
                } else {
                    $progressTracker(Formatter::formatSentence('Creating class "' . basename($path) . '"', 'Success'));
                }
            }, AuthType::cases());
        }

        private function getAuthenticationClass(AuthType $type): string
        {
            return match ($type) {
                AuthType::AUTH_JWT => 'JwtAuthenticator',
                AuthType::AUTH_BASIC => 'BasicAuthenticator',
                AuthType::AUTH_DEFAULT, AuthType::AUTH_ALL => 'DefaultAuthenticator',
                default => throw new \RuntimeException('Unsupported authentication type "' . $type->value . '"')
            };
        }

        private function createAuthMethod(AuthType $type): ?string
        {
            if (!is_dir($this->location)) {
                mkdir($this->location, LocalStorage::FILE_MODE, true);
            }
            $className = $this->getAuthenticationClass($type);
            $filepath = $this->location . DIRECTORY_SEPARATOR . $className . '.php';
            $shortPath = substr($filepath, strlen(Framework::DIR_APPS) + 1);
            if (is_file($filepath)) {
                throw new \RuntimeException('File "' . $shortPath . '" exists.');
            }
            $filename = 'auth' . DIRECTORY_SEPARATOR . $type->value . '.txt';
            $testTemplate = CommandContract::ASSETS . DIRECTORY_SEPARATOR . $filename;
            $search = ['{namespace}', '{class_name}'];
            $replace = [$this->namespace, $className];
            $testContent = str_replace($search, $replace, file_get_contents($testTemplate));
            return file_put_contents($filepath, $testContent) !== false ? $shortPath : null;
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Authentication type "' . $this->type->value . '" does not exists', 'Failed'));
                return false;
            }
            $intext = 'Deleting authentication type "' . $this->type->value . '"';
            $result = unlink($this->location) !== false;
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            return $result;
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
            return $this->className;
        }

        public function getProject(): ProjectBuilder
        {
            return $this->version->getProject();
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }
    }

}