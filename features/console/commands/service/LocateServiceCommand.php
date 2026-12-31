<?php

/**
 * Command to locate a project service.
 *
 * This command shows the filesystem path to the services of a given project module.
 * It can be executed interactively (via console prompts) or by passing arguments
 * directly in the format "project@version@module".
 *
 * @author goddy
 * @created May 3, 2026 at 8:59:28 PM
 */

namespace features\console\commands\service {

    use features\console\builders\ProjectBuilder;
    use features\console\builders\ProjectModuleBuilder;
    use features\console\builders\ProjectVersionBuilder;
    use features\console\builders\ServiceBuilder;
    use features\console\CommandContract;
    use features\console\CommandRegistry;
    use features\console\helpers\ModuleName;
    use features\console\helpers\ResourceName;
    use features\console\ResourceSelector;

    final class LocateServiceCommand extends CommandContract
    {

        /**
         * The name of the project whose services are being located.
         *
         * @var string
         */
        private readonly string $projectName;

        /**
         * The version number of the project.
         *
         * @var string
         */
        private readonly string $versionNumber;

        /**
         * Module service class.
         *
         * @var string
         */
        private readonly string $serviceName;

        /**
         * The module name within the project version.
         *
         * @var ModuleName
         */
        private readonly ModuleName $moduleName;

        /**
         * Initializes the command with its registry and metadata.
         *
         * @param CommandRegistry $registry The command registry instance.
         */
        public function __construct(CommandRegistry $registry)
        {
            parent::__construct(
                    $registry,
                    'locate:service',
                    'project_name@version_number@module_name[@service_name]',
                    'Show the full path to an existing project services. If no service class provided module name will be used instead.',
                    'blog@v1@posts'
            );
        }

        /**
         * Executes the locate operation.
         *
         * Uses the {@see ModuleBuilder} to build the module and
         * {@see ServiceBuilder} to locate the services path.
         *
         * @return void
         */
        public function execute(): void
        {
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $module = new ProjectModuleBuilder($version, $this->moduleName);
            $service = new ServiceBuilder($module, $this->serviceName);
            $service->locate();
        }

        /**
         * Parses command arguments or prompts the user interactively.
         *
         * - If no arguments are provided, prompts the user to select a project,
         *   version, and module interactively.
         * - If arguments are provided, expects the format "project@version@module".
         *   Splits the string into project name, version number, and module name.
         *
         * @param string ...$args The command arguments (project@version@module).
         *
         * @return string|null A string containing "project@version@module" or null if skipped.
         *
         * @throws \ArgumentCountError If fewer than three arguments are provided.
         */
        public function parse(string ...$args): ?string
        {
            if (empty($args)) {
                $selector = new ResourceSelector();
                $this->projectName = $selector->selectProject();
                $this->versionNumber = $selector->selectProjectVersion();
                $this->moduleName = $selector->selectModule();
                $this->serviceName = $selector->selectServiceClass();
            } else {
                $values = explode(self::SEPARATOR, $args[0]);
                if (count($values) < 3) {
                    throw new \ArgumentCountError('At least three arguments are required.');
                }
                $this->projectName = ResourceName::create($values[0])->shortName;
                $this->versionNumber = ResourceName::create($values[1])->shortName;
                $this->moduleName = ModuleName::create($values[2]);
                $this->serviceName = ResourceName::create($values[3] ?? $this->moduleName->className)->longName;
            }
            $parameters = $this->projectName . self::SEPARATOR . $this->versionNumber;
            $parameters .= self::SEPARATOR . $this->moduleName->originalValue;
            return $parameters . self::SEPARATOR . $this->serviceName;
        }
    }

}
