<?php

/**
 * Description of ProjectBuilder
 * @author goddy
 *
 * @since May 2, 2026 at 12:08:32 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\helpers\ProjectMetaData;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;
    use features\utils\Directory;
    use shani\launcher\Framework;
    use shani\utils\VirtualHostMapper;

    final class MyProjectBuilder implements LightBuilderInterface
    {

        public const DEFAULT_VERSION_NUMBER = 'v1';

        public readonly ProjectMetaData $metadata;
        public readonly MyVirtualHostBuilder $vhost;
        public readonly CGIBuilder $cgi;

        private function __construct(ProjectMetaData $metadata)
        {
            $this->metadata = $metadata;
            $this->vhost = MyVirtualHostBuilder::fromMetaData($metadata->projectName, $metadata->hostName);
        }

        public static function fromMetaData(string $projectName, string $hostName): MyProjectBuilder
        {
            return new self(new ProjectMetaData($projectName, $hostName));
        }

        #[\Override]
        public function build(\Closure $progressTracker): self
        {
            if ($this->resourceExists()) {
                throw new \RuntimeException('Project "' . $this->metadata->projectName . '" already exists');
            }
            mkdir($this->metadata->projectDirectory, LocalStorage::FILE_MODE, true);
            $this->vhost->build($progressTracker);

            $version = new ProjectVersionBuilder($this->vhost, self::DEFAULT_VERSION_NUMBER);
            $version->build($progressTracker);

            $this->copyCGIfiles($progressTracker);
            return $this;
        }

        #[\Override]
        public function resourceExists(): bool
        {
            return $this->metadata->projectExists();
        }

        public function locate(): void
        {
            if ($this->resourceExists()) {
                ConsoleIO::output($this->metadata->projectDirectory);
            }
        }

        public function getVersions(): \Generator
        {
            $supportedVersions = $this->vhost->getConfigurations()->supportedVersions;
            if (empty($supportedVersions)) {
                throw new \InvalidArgumentException('No version found for project "' . $this->metadata->projectName . '"');
            }
            foreach ($supportedVersions as $vnum => $v) {
                yield new ProjectVersionBuilder($this->vhost, $vnum);
            }
        }

        public function delete(\Closure $progressTracker): void
        {
            $this->vhost->delete($progressTracker);
            $resultText = Directory::delete($this->metadata->projectDirectory) ? 'Success' : 'Failed';
            $intext = 'Deleting project "' . $this->metadata->projectName . '"';
            $progressTracker(Formatter::formatSentence($intext, $resultText));
        }

        public function getActiveHost(): ?MyVirtualHostBuilder
        {
            try {
                return self::fromName($this->metadata->projectName)->vhost;
            } catch (\Exception) {
                return null;
            }
        }

        public static function fromName(string $projectName): MyProjectBuilder
        {
            $hostfiles = glob(Framework::DIR_HOSTS . '/*.yml');
            foreach ($hostfiles as $file) {
                $config = yaml_parse_file($file);
                if ($config['project_name'] === $projectName) {
                    return MyProjectBuilder::fromMetaData($projectName, basename($file, '.yml'));
                }
            }
            throw new \InvalidArgumentException('Project "' . $projectName . '" has no host');
        }

        public static function getAll(): \Generator
        {
            $directories = array_diff(scandir(Framework::DIR_APPS), ['.', '..']);
            if (empty($directories)) {
                throw new \RuntimeException('No project found.');
            }
            foreach ($directories as $projectName) {
                yield MyProjectBuilder::fromName($projectName);
            }
        }
    }

}
