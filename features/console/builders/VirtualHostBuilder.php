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
    use features\storage\LocalStorage;
    use features\utils\Directory;
    use shani\launcher\Framework;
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
            $this->directory = Framework::DIR_HOSTS . DIRECTORY_SEPARATOR . $this->hostName;
            $this->location = $this->directory . self::SUFFIX;
        }

        public function build(\Closure $progressTracker): void
        {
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

        public static function nameExists(string $hostname): bool
        {
            return is_file(Framework::DIR_HOSTS . DIRECTORY_SEPARATOR . $hostname . self::SUFFIX);
        }
    }

}
