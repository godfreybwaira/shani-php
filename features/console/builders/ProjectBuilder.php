<?php

/**
 * Description of ProjectBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\helpers\Formatter;
    use features\console\helpers\HostName;
    use features\console\helpers\ModuleName;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;
    use features\utils\Directory;
    use shani\launcher\Framework;

    final class ProjectBuilder implements LightBuilderInterface
    {

        private readonly string $hostName;
        private readonly string $projectName;
        private readonly string $location;
        private readonly VirtualHostBuilder $vhost;
        private readonly CGIBuilder $cgi;
        private readonly ProjectVersionBuilder $version;

        public const DEFAULT_VERSION_NUMBER = 'v1';

        public function __construct(string $projectName, string $hostName)
        {
            $this->hostName = HostName::create($hostName);
            $this->projectName = ModuleName::create($projectName)->directoryName;
            $this->location = Framework::DIR_APPS . DIRECTORY_SEPARATOR . $this->projectName;
            /////////////////////////
            $this->vhost = new VirtualHostBuilder($this);
            $this->version = new ProjectVersionBuilder($this, self::DEFAULT_VERSION_NUMBER);
            $this->cgi = new CGIBuilder($this);
        }

        public static function fromName(string $projectName): ProjectBuilder
        {
            $hosts = VirtualHostBuilder::getAll();
            foreach ($hosts as $vhost) {
                $project = $vhost->getProject();
                if ($project->getName() === $projectName) {
                    return $project;
                }
            }
            throw new \InvalidArgumentException('Project "' . $projectName . '" does not exists or has no host');
        }

        public static function getAll(): \Generator
        {
            $directories = array_diff(scandir(Framework::DIR_APPS), ['.', '..']);
            if (empty($directories)) {
                throw new \RuntimeException('No project found.');
            }
            foreach ($directories as $projectName) {
                yield ProjectBuilder::fromName($projectName);
            }
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->exists()) {
                throw new \RuntimeException('Project "' . $this->projectName . '" already exists');
            }
            $resultText = mkdir($this->location, LocalStorage::FILE_MODE, true) ? 'Success' : 'Failed';
            $intext = 'Creating project: ' . $this->projectName;
            $progressTracker(Formatter::formatSentence($intext, $resultText));
            ///////////////////////
            $this->vhost->build($progressTracker);
            $this->version->build($progressTracker);
            $this->cgi->build($progressTracker);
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
            return $this->projectName;
        }

        public function getHostName(): string
        {
            return $this->hostName;
        }

        public function getVirtualHost(): VirtualHostBuilder
        {
            return $this->vhost;
        }

        public function hasVirtualHost(): bool
        {
            $hosts = VirtualHostBuilder::getAll();
            foreach ($hosts as $host) {
                if ($host->getProject()->getName() === $this->projectName) {
                    return true;
                }
            }
            return false;
        }

        public function delete(\Closure $progressTracker): bool
        {
            $this->cgi->delete($progressTracker);
            $versions = $this->getVersions();
            foreach ($versions as $version) {
                $version->delete($progressTracker);
            }
            $this->vhost->delete($progressTracker);
            $intext = 'Deleting project: ' . $this->projectName;
            $result = Directory::delete($this->location);
            $outtext = $result ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence($intext, $outtext));
            return $result;
        }

        public function getProject(): ProjectBuilder
        {
            return $this;
        }

        public function getVersions(): \Generator
        {
            $versions = $this->vhost->getConfigurations()->supportedVersions;
            foreach ($versions as $number => $version) {
                yield new ProjectVersionBuilder($this, $number);
            }
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }
    }

}
