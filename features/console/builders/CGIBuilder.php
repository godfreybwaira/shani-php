<?php

/**
 * Description of CGIBuilder
 * @author goddy
 *
 * @since v1.0: Dec 28, 2026 at 9:21:37 AM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;
    use features\utils\Directory;
    use shani\launcher\Framework;
    use shani\utils\VirtualHostMapper;

    final class CGIBuilder implements LightBuilderInterface
    {

        public const DEFAULT_NAME = '.cgi';

        private readonly ProjectBuilder $project;
        private readonly string $location;

        public function __construct(ProjectBuilder $project)
        {
            $this->project = $project;
            $this->location = $project->getLocation() . DIRECTORY_SEPARATOR . self::DEFAULT_NAME;
        }

        private function cleanApacheFiles(VirtualHostMapper $mapper): string
        {
            $shaniRoot = basename(SHANI_SERVER_ROOT);
            $assetDir = substr(Framework::DIR_ASSETS, strlen(SHANI_SERVER_ROOT) + 1);
            $storageDir = substr(Framework::DIR_STORAGE, strlen(SHANI_SERVER_ROOT) + 1);
            $sslDir = substr(Framework::DIR_SSL, strlen(SHANI_SERVER_ROOT) + 1);
            ///////////////////////////////////////////
            $search = [
                '{{shani_root}}', '{{asset_dir}}', '{{ssl_dir}}', '{{storage_dir}}',
                '{{domain_name}}', '{{public_bucket}}'
            ];
            $replace = [
                $shaniRoot, $assetDir, $sslDir, $storageDir, $this->project->getHostName(),
                $mapper->publicBucket
            ];
            ///////////////////////////////////////////
            $apachePath = $this->location . '/apache/apache.conf';
            $content = str_replace($search, $replace, file_get_contents($apachePath));
            ///////////////////////////////////////////
            $outtext = file_put_contents($apachePath, $content) !== false ? 'Success' : 'Failed';
            return Formatter::formatSentence('Cleaning Apache file:', $outtext);
        }

        private function cleanNginxFiles(VirtualHostMapper $mapper): string
        {
            $domainName = $this->project->getHostName();
            $cgiDir = basename($this->location) . '/nginx';
            $path = dirname($this->location) . DIRECTORY_SEPARATOR . $cgiDir;
            $nginxFile = $path . '/nginx.conf';
            $customFile = $path . '/custom.conf';
            $appDirpath = substr($this->project->getLocation(), strlen(dirname(SHANI_SERVER_ROOT)) + 1);
            $assetDir = substr(Framework::DIR_ASSETS, strlen(SHANI_SERVER_ROOT) + 1);
            $storageDir = substr(Framework::DIR_STORAGE, strlen(SHANI_SERVER_ROOT) + 1);
            ///////////////////////////////////////////
            $search1 = [
                '{{app_dirpath}}', '{{asset_dir}}', '{{private_bucket}}',
                '{{storage_dir}}', '{{public_bucket}}', '{{domain_name}}'
            ];
            $replace1 = [
                $appDirpath . '/' . $cgiDir, $assetDir, $mapper->privateBucket,
                $storageDir, $mapper->publicBucket, $domainName
            ];
            $nginxContent = str_replace($search1, $replace1, file_get_contents($nginxFile));
            file_put_contents($nginxFile, $nginxContent);
            $search = ['{{shani_root}}', '{{domain_name}}', '{{php_version}}'];
            $replace = [basename(SHANI_SERVER_ROOT), $domainName, Framework::MIN_PHP_VERSION];
            $content = str_replace($search, $replace, file_get_contents($customFile));
            ///////////////////////////////////////////
            $outtext = file_put_contents($customFile, $content) !== false ? 'Success' : 'Failed';
            return Formatter::formatSentence('Cleaning nginx files:', $outtext);
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->exists()) {
                throw new \RuntimeException('CGI configurations already exists.');
            }
            $source = CommandContract::ASSETS . '/cgi';
            if (Directory::copy($source, $this->location)) {
                $mapper = $this->project->getVirtualHost()->getConfigurations();
                $progressTracker($this->cleanApacheFiles($mapper));
                $progressTracker($this->cleanNginxFiles($mapper));
            }
        }

        public function exists(): bool
        {
            return is_dir($this->location);
        }

        public function getLocation(): string
        {
            return $this->project->getLocation() . DIRECTORY_SEPARATOR . self::DEFAULT_NAME;
        }

        public function getName(): string
        {
            return self::DEFAULT_NAME;
        }

        public function delete(\Closure $progressTracker): bool
        {
            $result = Directory::delete($this->location) ? 'Success' : 'Failed';
            $resultText = $result ? 'Success' : 'Failed';
            $texts = Formatter::formatSentence('Delete cgi folder: ' . $this->getName(), $resultText);
            $progressTracker($texts);
            return $result;
        }

        public function getProject(): ProjectBuilder
        {
            return $this->project;
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }
    }

}
