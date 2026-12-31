<?php

/**
 * Description of VirtualHostBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;
    use features\utils\Directory;
    use shani\launcher\Framework;
    use shani\utils\ShaniUtils;
    use shani\utils\VirtualHostMapper;

    final class VirtualHostBuilder implements LightBuilderInterface
    {

        public const SUFFIX = '.yml';

        private readonly ProjectBuilder $project;
        private readonly string $location;
        private readonly string $directory;
        private readonly string $hostName;
        private readonly VirtualHostMapper $hostConfig;

        public function __construct(ProjectBuilder $project)
        {
            $this->project = $project;
            $this->hostName = $project->getHostName();
            $this->location = self::getPath($this->hostName);
            $this->directory = ShaniUtils::trimSuffix($this->location, self::SUFFIX);
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->project->hasVirtualHost()) {
                throw new \RuntimeException('Only one host per project is allowed. Create alias instead.');
            }
            if ($this->exists()) {
                throw new \RuntimeException('Host name "' . $this->hostName . '" already exists');
            }
            if (AliasBuilder::existsByName($this->hostName)) {
                throw new \RuntimeException('Alias name "' . $this->hostName . '" already exists');
            }
            if (!$this->project->exists()) {
                throw new \RuntimeException('Project "' . $this->project->getName() . '" does not exists');
            }
            $template = file_get_contents(CommandContract::ASSETS . '/vhost.yml');
            $search = ['{project_name}', '{default_version}'];
            $replace = [$this->project->getName(), ProjectBuilder::DEFAULT_VERSION_NUMBER];
            $content = str_replace($search, $replace, $template);

            $outtext = file_put_contents($this->location, $content) !== false ? 'Success' : 'Failed';
            $resultText = mkdir($this->directory, LocalStorage::FILE_MODE, true) ? 'Success' : 'Failed';

            $progressTracker(Formatter::formatSentence('Creating host directory: ' . basename($this->directory), $resultText));
            $progressTracker(Formatter::formatSentence('Creating host file: ' . $this->hostName, $outtext));
        }

        public function exists(): bool
        {
            return is_file($this->location);
        }

        public function getLocation(): string
        {
            return $this->location;
        }

        public function getDirectory(): string
        {
            return $this->directory;
        }

        public function getName(): string
        {
            return $this->hostName;
        }

        public static function getAll(): \Generator
        {
            $hostfiles = glob(Framework::DIR_HOSTS . '/*' . self::SUFFIX);
            if (empty($hostfiles)) {
                throw new \RuntimeException('No host found.');
            }
            foreach ($hostfiles as $file) {
                $config = yaml_parse_file($file);
                $project = new ProjectBuilder($config['project_name'], basename($file, self::SUFFIX));
                yield new VirtualHostBuilder($project);
            }
        }

        public function getAliases(): \Generator
        {
            $files = glob(Framework::DIR_HOSTS . '/*' . AliasBuilder::SUFFIX);
            foreach ($files as $file) {
                if (file_get_contents($file) === $this->hostName) {
                    yield new AliasBuilder($this, basename($file, AliasBuilder::SUFFIX));
                }
            }
        }

        public function getConfigurations(): VirtualHostMapper
        {
            if (!isset($this->hostConfig)) {
                $this->hostConfig = VirtualHostMapper::fromArray(yaml_parse_file($this->location));
            }
            return $this->hostConfig;
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Host "' . $this->hostName . '" does not exists', 'Failed'));
                return false;
            }
            if (Directory::delete($this->directory)) {
                $aliases = $this->getAliases();
                foreach ($aliases as $alias) {
                    $alias->delete($progressTracker);
                }
            }
            $intext = 'Deleting host: ' . $this->hostName;
            $result = unlink($this->location);
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            return $result;
        }

        public function getProject(): ProjectBuilder
        {
            return $this->project;
        }

        public function isBroken(): bool
        {
            return !$this->project->exists();
        }

        private static function getPath(string $hostname): string
        {
            return Framework::DIR_HOSTS . DIRECTORY_SEPARATOR . $hostname . self::SUFFIX;
        }

        public static function nameExists(string $hostname): bool
        {
            return is_file(self::getPath($hostname));
        }

        public static function fromName(string $hostName): VirtualHostBuilder
        {
            if (!self::nameExists($hostName)) {
                throw new \InvalidArgumentException('Host "' . $hostName . '" does not exists');
            }
            $config = yaml_parse_file(self::getPath($hostName));
            $project = new ProjectBuilder($config['project_name'], $hostName);
            return $project->getVirtualHost();
        }

        public function rename(string $newName, \Closure $progressTracker): void
        {
            if (!$this->exists()) {
                throw new \InvalidArgumentException('Host "' . $this->hostName . '" does not exists.');
            }
            $project = new ProjectBuilder($this->project->getName(), $newName);
            $newVhost = $project->getVirtualHost();
            if ($newVhost->exists()) {
                throw new \InvalidArgumentException('Host name "' . $newName . '" already exists.');
            }
            $intext = 'Renaming a host: ' . $this->hostName . ' => ' . $newVhost->getName();
            $renamed = rename($this->directory, $newVhost->getDirectory()) &&
                    rename($this->location, $newVhost->getLocation());
            $outtext = $renamed ? 'Success' : 'Failed';
            $aliases = $this->getAliases();
            if ($renamed) {
                foreach ($aliases as $alias) {
                    file_put_contents($alias->getLocation(), $newVhost->getName());
                }
            }
            $progressTracker(Formatter::formatSentence($intext, $outtext));
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }

        public function hasVersion(string $versionNumber): bool
        {
            return !empty($this->getConfigurations()->supportedVersions[$versionNumber]);
        }

        public function setDefaultVersion(string $versionNumber): string
        {
            if (!$this->hasVersion($versionNumber)) {
                throw new \InvalidArgumentException('Project version "' . $versionNumber . '" not registered on host file');
            }
            $defaultVersion = $this->getConfigurations()->defaultVersion;
            if ($defaultVersion === $versionNumber) {
                throw new \InvalidArgumentException('Project version "' . $versionNumber . '" is already the default version');
            }
            $oldContent = file_get_contents($this->location);
            $newContent = str_replace('default: ' . $defaultVersion, 'default: ' . $versionNumber, $oldContent);
            $resultText = file_put_contents($this->location, $newContent) !== false ? 'Success' : 'Failed';
            return Formatter::formatSentence('Changing default version to ' . $versionNumber, $resultText);
        }
    }

}
