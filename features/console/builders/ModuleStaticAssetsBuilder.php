<?php

/**
 * Description of ModuleStaticAssetsBuilder
 * @author goddy
 *
 * @since v1.0: Dec 28, 2026 at 4:20:17 PM
 */

namespace features\console\builders {

    use features\console\CommandContract;
    use features\console\helpers\Formatter;
    use features\console\printer\ConsoleIO;
    use features\storage\LocalStorage;
    use shani\launcher\Framework;

    final class ModuleStaticAssetsBuilder implements LightBuilderInterface
    {

        public const VIEW_DIR = '/presentation/views';
        public const LANG_DIR = '/presentation/lang';

        private readonly ProjectModuleBuilder $module;
        private readonly string $location;

        public function __construct(ProjectModuleBuilder $module)
        {
            $this->module = $module;
            $this->location = $module->getLocation();
        }

        private function createViews(): ?string
        {
            $viewPath = $this->module->getViewDirectory();
            if (is_dir($viewPath)) {
                return null;
            }
            mkdir($viewPath, LocalStorage::FILE_MODE, true);
            $destination = $viewPath . DIRECTORY_SEPARATOR . Framework::HOME_FUNCTION . '.php';
            $intext = 'Creating view: ' . Framework::HOME_FUNCTION;
            $outtext = copy(CommandContract::ASSETS . '/view.txt', $destination) ? 'Success' : 'Failed';
            return Formatter::formatSentence($intext, $outtext);
        }

        private function createLanguage(): ?string
        {
            $languagePath = $this->module->getLanguageDirectory();
            $languagePath .= DIRECTORY_SEPARATOR . Framework::HOME_FUNCTION;
            if (is_dir($languagePath)) {
                return null;
            }
            mkdir($languagePath, LocalStorage::FILE_MODE, true);
            $intext = 'Creating language directory: ' . Framework::HOME_FUNCTION;
            $outtext = copy(CommandContract::ASSETS . '/lang.txt', $languagePath . '/en.php') ? 'Success' : 'Failed';
            return Formatter::formatSentence($intext, $outtext);
        }

        public function build(\Closure $progressTracker): void
        {
            $progressTracker($this->createViews());
            $progressTracker($this->createLanguage());
        }

        public function delete(\Closure $progressTracker): bool
        {
            return false;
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
            return '';
        }

        public function getProject(): ProjectBuilder
        {
            return $this->module->getProject();
        }

        public function locate(): void
        {
            if ($this->exists()) {
                ConsoleIO::output($this->location);
            }
        }
    }

}
