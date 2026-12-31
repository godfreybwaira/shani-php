<?php

/**
 * Description of ProjectConfigBuilder
 * @author goddy
 *
 * @since v1.0: Dec 28, 2026 at 12:28:46 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;

    final class ProjectConfigBuilder implements LightBuilderInterface
    {

        public const CONFIG_DIR = 'configs';
        private const CONFIG_FILE = 'config.yml';

        private readonly ProjectVersionBuilder $version;
        private readonly string $location;

        public function __construct(ProjectVersionBuilder $version)
        {
            $this->version = $version;
            $this->location = $this->getProject()->getVirtualHost()->getDirectory() . DIRECTORY_SEPARATOR . $this->getName();
        }

        public function build(\Closure $progressTracker): void
        {
            if ($this->exists()) {
                throw new \RuntimeException('Version configuration "' . $this->getName() . '" already exists.');
            }
            $template = CommandContract::ASSETS . DIRECTORY_SEPARATOR . self::CONFIG_FILE;
            $search = [
                '{setting_ns}', '{test_ns}', '{command_ns}', '{profile_path}'
            ];
            $replace = [
                $this->version->getSettingBuilder()->getNamespace(),
                $this->version->getTestBuilder()->getNamespace(),
                $this->version->getCommandBuilder()->getNamespace(),
                $this->version->getNamespaceAsPath() . DIRECTORY_SEPARATOR .
                self::CONFIG_DIR . DIRECTORY_SEPARATOR . 'profiles'
            ];
            $templateContent = str_replace($search, $replace, file_get_contents($template));
            $outtext = file_put_contents($this->location, $templateContent) !== false ? 'Success' : 'Failed';
            $progressTracker(Formatter::formatSentence('Creating configuration file: ' . $this->getName(), $outtext));
        }

        public function delete(\Closure $progressTracker): bool
        {
            if (!$this->exists()) {
                $progressTracker(Formatter::formatSentence('Configuration file "' . $this->getName() . '" does not exists.', 'Failed'));
                return false;
            }
            $result = unlink($this->location);
            $intext = 'Deleting configuration:' . $this->getName();
            $progressTracker(Formatter::formatSentence($intext, $result ? 'Success' : 'Failed'));
            return $result;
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
            return $this->version->getName() . '-' . self::CONFIG_FILE;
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
