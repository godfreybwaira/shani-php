<?php

/**
 * Description of AliasBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\helpers\Formatter;
    use features\console\helpers\HostName;
    use features\console\printer\ConsoleIO;
    use shani\launcher\Framework;

    final class AliasBuilder implements LightBuilderInterface
    {

        public const SUFFIX = '.alias';

        private readonly string $location;
        private readonly string $aliasName;
        private readonly VirtualHostBuilder $vhost;

        public function __construct(VirtualHostBuilder $vhost, string $aliasName)
        {
            $this->vhost = $vhost;
            $this->aliasName = HostName::create($aliasName);
            $this->location = self::getPath($this->aliasName);
        }

        public static function fromName(string $aliasName): AliasBuilder
        {
            if (self::existsByName($aliasName)) {
                $filepath = self::getPath($aliasName);
                $vhost = VirtualHostBuilder::fromName(file_get_contents($filepath));
                return new AliasBuilder($vhost, $aliasName);
            }
            throw new \InvalidArgumentException('Host alias "' . $aliasName . '" does not exists');
        }

        public static function existsByName($aliasName): bool
        {
            return is_file(self::getpath($aliasName));
        }

        private static function getpath($aliasName): string
        {
            return Framework::DIR_HOSTS . DIRECTORY_SEPARATOR . $aliasName . self::SUFFIX;
        }

        public function rename(string $newName, \Closure $progressTracker): void
        {
            if (!$this->exists()) {
                throw new \InvalidArgumentException('Alias "' . $this->aliasName . '" does not exists.');
            }
            $newAlias = new AliasBuilder($this->vhost, $newName);
            if ($newAlias->exists() || VirtualHostBuilder::nameExists($newName)) {
                throw new \InvalidArgumentException('Name "' . $newName . '" already exists.');
            }
            $intext = 'Renaming alias from "' . $this->aliasName . '" to "' . $newAlias->aliasName . '"';
            $outtext = rename($this->location, $newAlias->getLocation()) ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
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
            return $this->aliasName;
        }

        public function isBroken(): bool
        {
            return !$this->vhost->exists();
        }

        public function build(\Closure $progressTracker): void
        {
            if (!$this->vhost->exists()) {
                $errorMsg = 'Could not create alias "' . $this->aliasName . '", host "';
                $errorMsg .= $this->vhost->getName() . '" does not exists.';
                throw new \RuntimeException($errorMsg);
            }
            if ($this->exists() || VirtualHostBuilder::nameExists($this->aliasName)) {
                throw new \InvalidArgumentException('Name "' . $this->aliasName . '" already exists.');
            }
            $intext = 'Creating alias "' . $this->aliasName . '"';
            $outtext = file_put_contents($this->location, $this->vhost->getName()) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Alias "' . $this->aliasName . '" does not exists.', 'Failed'));
                return false;
            }
            $intext = 'Deleting alias: ' . $this->aliasName;
            $result = unlink($this->location);
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            return $result;
        }

        public function getProject(): ProjectBuilder
        {
            return $this->vhost->getProject();
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }
    }

}
