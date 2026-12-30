<?php

/**
 * Description of AliasBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;
    use shani\launcher\Framework;

    final class AliasBuilder implements LightBuilderInterface
    {

        private readonly string $location;
        public readonly string $aliasName;
        public readonly MyVirtualHostBuilder $vhost;

        public function __construct(MyVirtualHostBuilder $vhost, string $aliasName)
        {
            $this->vhost = $vhost;
            $this->aliasName = strtolower($aliasName);
            $this->location = Framework::DIR_HOSTS . DIRECTORY_SEPARATOR . $aliasName . '.alias';
        }

        public function locate(): void
        {
            if ($this->resourceExists()) {
                ConsoleIO::output($this->location);
            }
        }

        public function delete(\Closure $progressTracker): void
        {
            $intext = 'Deleting alias "' . $this->aliasName . '"';
            $outtext = $this->resourceExists() && unlink($this->location) ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
        }

        public function rename(string $newName, \Closure $progressTracker): void
        {
            if (!$this->resourceExists()) {
                throw new \InvalidArgumentException('Alias "' . $this->aliasName . '" does not exists.');
            }
            $newAlias = new AliasBuilder($this->vhost, $newName);
            if ($newAlias->resourceExists()) {
                throw new \InvalidArgumentException('Alias name "' . $newName . '" already exists.');
            }
            $intext = 'Renaming alias from "' . $this->aliasName . '" to "' . $newAlias->aliasName . '"';
            $outtext = rename($this->location, $newAlias->location) ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
        }

        public static function fromAliasName(string $aliasName): AliasBuilder
        {
            $filepath = self::getPath($aliasName);
            if (is_file($filepath)) {
                $vhost = MyVirtualHostBuilder::fromHostName(file_get_contents($filepath));
                return new AliasBuilder($vhost, $aliasName);
            }
            throw new \InvalidArgumentException('Host alias "' . $aliasName . '" does not exists');
        }

        #[\Override]
        public function build(\Closure $progressTracker): self
        {
            if (!$this->vhost->resourceExists()) {
                $errorMsg = 'Could not create alias "' . $this->aliasName . '", host "';
                $errorMsg .= $this->vhost->metadata->hostName . '" does not exists.';
                throw new \RuntimeException($errorMsg);
            }
            if ($this->resourceExists()) {
                throw new \InvalidArgumentException('Alias "' . $this->aliasName . '" already exists.');
            }
            if (MyVirtualHostBuilder::existsByName($this->aliasName)) {
                throw new \InvalidArgumentException('Host with name "' . $this->aliasName . '" already exists.');
            }
            $intext = 'Creating alias "' . $this->aliasName . '"';
            $outtext = file_put_contents($this->location, $this->vhost->metadata->hostName) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            return $this;
        }

        #[\Override]
        public function resourceExists(): bool
        {
            return self::existsByName($this->aliasName);
        }

        public function isBroken(): bool
        {
            return !$this->vhost->metadata->hostExists();
        }

        public static function existsByName(string $aliasName): bool
        {
            return is_file(self::getPath($aliasName));
        }

        private static function getPath(string $aliasName): string
        {
            return Framework::DIR_HOSTS . DIRECTORY_SEPARATOR . $aliasName . '.alias';
        }

        public static function getAll(): \Generator
        {
            $aliases = glob(Framework::DIR_HOSTS . '/*.alias');
            foreach ($aliases as $aliasPath) {
                $vhost = MyVirtualHostBuilder::fromHostName(file_get_contents($aliasPath));
                yield new AliasBuilder($vhost, basename($aliasPath, '.alias'));
            }
        }

        public static function getAllBroken(): \Generator
        {
            $aliases = glob(Framework::DIR_HOSTS . '/*.alias');
            foreach ($aliases as $aliasPath) {
                $hostName = file_get_contents($aliasPath);
                if (!MyVirtualHostBuilder::existsByName($hostName)) {
                    yield $aliasPath;
                }
            }
        }

        public static function getAllByHostName(string $hostName): \Generator
        {
            $aliases = glob(Framework::DIR_HOSTS . '/*.alias');
            $vhost = MyVirtualHostBuilder::fromHostName($hostName);
            foreach ($aliases as $aliasName) {
                if (file_get_contents($aliasName) === $hostName) {
                    yield new AliasBuilder($vhost, basename($aliasName, '.alias'));
                }
            }
        }
    }

}
