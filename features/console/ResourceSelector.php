<?php

namespace features\console {

    use features\console\builders\AliasBuilder;
    use features\console\builders\ControllerBuilder;
    use features\console\builders\DtoBuilder;
    use features\console\builders\EntityBuilder;
    use features\console\builders\ProjectBuilder;
    use features\console\builders\ProjectModuleBuilder;
    use features\console\builders\ProjectVersionBuilder;
    use features\console\builders\ServiceBuilder;
    use features\console\builders\VirtualHostBuilder;
    use features\console\helpers\AsymmetricKeyPairType;
    use features\console\helpers\AuthType;
    use features\console\helpers\ModuleName;
    use features\console\helpers\SelectedProjectResource;
    use features\console\printer\ConsoleIO;
    use features\crypto\CryptoAlgorithm;

    /**
     * Handles interactive resource selection for console operations.
     *
     * Provides methods to select projects, hosts, aliases, versions, modules,
     * and HTTP request methods through console prompts.
     *
     * @author goddy
     * @created May 16, 2026 at 7:08:15 PM
     */
    final class ResourceSelector
    {

        private ?string $projectName;
        private ?string $versionNumber;
        private ?ModuleName $moduleName;
        private readonly ?string $hostName;
        private readonly ?string $aliasName;
        private readonly ?string $authType;
        private readonly bool $selected;

        public function __construct()
        {
            $selector = SelectedProjectResource::getInstance();
            $this->projectName = $selector->projectName;
            $this->versionNumber = $selector->versionNumber;
            $this->moduleName = $selector->moduleName;
            $this->selected = $selector->projectName !== null;
        }

        public function wasSelected(): bool
        {
            return $this->selected;
        }

        /**
         * Displays a list of resources and prompts the user to choose one.
         *
         * @param \Generator|array   $availableResources List of resources to choose from.
         * @param bool    $required           Whether selection is mandatory.
         * @param \Closure $cleaner           Function to clean/format resource names.
         *
         * @return string|null The selected resource name or null if skipped.
         */
        private static function resourceChooser(\Generator|array $availableResources, bool $required, \Closure $cleaner): ?string
        {
            $id = 0;
            $resources = [];
            foreach ($availableResources as $resourceName) {
                $resources[$id] = $cleaner($resourceName);
                ConsoleIO::output(($id + 1) . '. ' . $resources[$id]);
                $id++;
            }
            $choice = ConsoleIO::read('Enter your choice:', function (string $id) use ($resources, &$required) {
                if ($required || !empty($id)) {
                    $value = preg_match('/^[0-9]+$/', $id) === 1 ? (int) $id : null;
                    return $value !== null && isset($resources[$value - 1]);
                }
                return true;
            });
            return empty($choice) ? null : $resources[(int) $choice - 1];
        }

        /**
         * Prompts the user to select a project.
         *
         * @param bool $required Whether selection is mandatory.
         *
         * @return string|null The selected project name or null if skipped.
         */
        public function selectProject(bool $required = true): ?string
        {
            if (!empty($this->projectName)) {
                return $this->projectName;
            }
            if ($required) {
                ConsoleIO::output('Select a project:');
            } else {
                ConsoleIO::output('Select a project or press ENTER to skip:');
            }
            $projects = ProjectBuilder::getAll();
            $this->projectName = self::resourceChooser($projects, $required, fn(ProjectBuilder $p) => $p->getName());
            return $this->projectName;
        }

        public static function selectCipherAlgorithm(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select a cipher algorithm:');
            } else {
                ConsoleIO::output('Select a cipher algorithm or press ENTER to skip:');
            }
            $algorithms = openssl_get_cipher_methods();
            return self::resourceChooser($algorithms, $required, fn($s) => $s);
        }

        public static function selectCryptoAlgorithm(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select a cryptographic algorithm:');
            } else {
                ConsoleIO::output('Select a cryptographic algorithm or press ENTER to skip:');
            }
            $algorithms = CryptoAlgorithm::cases();
            return self::resourceChooser($algorithms, $required, fn(CryptoAlgorithm $s) => $s->value);
        }

        /**
         * Prompts the user to select a host configuration.
         *
         * @param bool $required Whether selection is mandatory.
         *
         * @return string|null The selected host name or null if skipped.
         */
        public function selectHost(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select a host:');
            } else {
                ConsoleIO::output('Select a host or press ENTER to skip:');
            }
            $hosts = VirtualHostBuilder::getAll();
            $this->hostName = self::resourceChooser($hosts, $required, fn(VirtualHostBuilder $s) => $s->getName());
            return $this->hostName;
        }

        /**
         * Prompts the user to select a host alias.
         *
         * @param bool $required Whether selection is mandatory.
         *
         * @return string|null The selected alias name or null if skipped.
         */
        public function selectAlias(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select a host alias:');
            } else {
                ConsoleIO::output('Select a host alias or press ENTER to skip:');
            }
            $aliases = AliasBuilder::getAll();
            $this->aliasName = self::resourceChooser($aliases, $required, fn(AliasBuilder $s) => $s->getName());
            return $this->aliasName;
        }

        /**
         * Prompts the user to select a project version.
         *
         * @param bool $required Whether selection is mandatory.
         *
         * @return string|null The selected version number or null if skipped.
         */
        public function selectProjectVersion(bool $required = true): ?string
        {
            if (!empty($this->versionNumber)) {
                return $this->versionNumber;
            }
            if ($required) {
                ConsoleIO::output('Select the project version:');
            } else {
                ConsoleIO::output('Select the project version or press ENTER to skip:');
            }
            $versions = ProjectBuilder::fromName($this->projectName)->getVersions();
            $this->versionNumber = self::resourceChooser($versions, $required, fn(ProjectVersionBuilder $s) => $s->getName());
            return $this->versionNumber;
        }

        /**
         * Prompts the user to select a module within the project version.
         *
         * @param bool $required Whether selection is mandatory.
         *
         * @return ModuleName|null The selected module name or null if skipped.
         */
        public function selectModule(bool $required = true): ?ModuleName
        {
            if (!empty($this->moduleName)) {
                return $this->moduleName;
            }
            if ($required) {
                ConsoleIO::output('Select the module:');
            } else {
                ConsoleIO::output('Select the module or press ENTER to skip:');
            }
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $name = self::resourceChooser($version->getModules(), $required, fn(ProjectModuleBuilder $m) => $m->getName());
            $this->moduleName = ModuleName::create($name);
            return $this->moduleName;
        }

        public function selectAuthType(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select authentication type:');
            } else {
                ConsoleIO::output('Select authentication type or press ENTER to skip:');
            }
            $this->authType = self::resourceChooser(AuthType::cases(), $required, fn(AuthType $a) => $a->value);
            return $this->authType;
        }

        public static function selectKeyPairType(bool $required = true): ?AsymmetricKeyPairType
        {
            if ($required) {
                ConsoleIO::output('Select a key pair:');
            } else {
                ConsoleIO::output('Select a key pair or press ENTER to skip:');
            }
            $keyPairs = AsymmetricKeyPairType::cases();
            $type = self::resourceChooser($keyPairs, $required, fn(AsymmetricKeyPairType $s) => $s->value);
            return AsymmetricKeyPairType::tryFrom($type);
        }

        public static function selectCurveName(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select a curve name:');
            } else {
                ConsoleIO::output('Select a curve name or press ENTER to skip:');
            }
            return self::resourceChooser(openssl_get_curve_names(), $required, fn($s) => $s);
        }

        public function selectController(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select a controller:');
            } else {
                ConsoleIO::output('Select a controller or press ENTER to skip:');
            }
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $module = new ProjectModuleBuilder($version, $this->moduleName);
            return self::resourceChooser($module->getControllers(), $required, fn(ControllerBuilder $s) => $s->getName());
        }

        public function selectEntity(bool $required = true): string
        {
            if ($required) {
                ConsoleIO::output('Select Entity name:');
            } else {
                ConsoleIO::output('Select Entity name or press ENTER to skip:');
            }
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $module = new ProjectModuleBuilder($version, $this->moduleName);
            return self::resourceChooser($module->getEntities(), $required, fn(EntityBuilder $s) => $s->getName());
        }

        public function selectDto(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select DTO:');
            } else {
                ConsoleIO::output('Select DTO or press ENTER to skip:');
            }
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $module = new ProjectModuleBuilder($version, $this->moduleName);
            return self::resourceChooser($module->getDtos(), $required, fn(DtoBuilder $s) => $s->getName());
        }

        public function selectServiceClass(bool $required = true): ?string
        {
            if ($required) {
                ConsoleIO::output('Select Service class:');
            } else {
                ConsoleIO::output('Select Service class or press ENTER to skip:');
            }
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $module = new ProjectModuleBuilder($version, $this->moduleName);
            return self::resourceChooser($module->getServices(), $required, fn(ServiceBuilder $s) => $s->getName());
        }
    }

}
