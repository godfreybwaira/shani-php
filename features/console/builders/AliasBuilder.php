<?php

/**
 * Description of AliasBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\helpers\Formatter;
    use features\console\helpers\ResourceName;
    use shani\launcher\Framework;

    final class AliasBuilder implements LightBuilderInterface
    {

        public const SUFFIX = '.alias';

        private readonly string $location;
        private readonly string $aliasName;
        private readonly VirtualHostBuilder $vhost;
        private readonly ResourceName $resource;

        public function __construct(VirtualHostBuilder $vhost, string $aliasName)
        {
            $this->vhost = $vhost;
            $this->resource = ResourceName::create($aliasName, self::SUFFIX);
            $this->aliasName = $this->resource->longName;
            $this->location = Framework::DIR_HOSTS . DIRECTORY_SEPARATOR . $this->aliasName;
        }

        public static function existsByName($aliasName): bool
        {
            return is_file(Framework::DIR_HOSTS . DIRECTORY_SEPARATOR . $aliasName . self::SUFFIX);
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
            if ($this->exists() || VirtualHostBuilder::nameExists($this->resource->shortName)) {
                throw new \InvalidArgumentException('Name "' . $this->resource->shortName . '" already exists.');
            }
            $intext = 'Creating alias "' . $this->aliasName . '"';
            $outtext = file_put_contents($this->location, $this->vhost->getName()) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if ($this->exists()) {
                throw new \RuntimeException('Alias "' . $this->aliasName . '" does not exists.');
            }
            $intext = 'Deleting alias "' . $this->aliasName . '"';
            $outtext = unlink($this->location) ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
        }

        public function getProject(): ProjectBuilder
        {
            return $this->vhost->getProject();
        }

        public static function getAll(): \Generator
        {
            $files = glob(Framework::DIR_HOSTS . '/*' . AliasBuilder::SUFFIX);
            foreach ($files as $file) {
                if (file_get_contents($file) === $this->hostName) {
                    yield new AliasBuilder($this, basename($file, AliasBuilder::SUFFIX));
                }
            }
        }
    }

}
