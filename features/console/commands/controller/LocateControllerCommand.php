<?php

/**
 * Command to locate project controllers.
 *
 * This command shows the filesystem path to the controllers of a specific module
 * within a given project version. It can be executed interactively (via console prompts)
 * or by passing arguments directly in the format "project@version@module@method".
 *
 * @author goddy
 * @created May 3, 2026 at 8:59:28 PM
 */

namespace features\console\commands\controller {

    use features\console\builders\ControllerBuilder;
    use features\console\builders\ProjectBuilder;
    use features\console\builders\ProjectModuleBuilder;
    use features\console\builders\ProjectVersionBuilder;
    use features\console\CommandContract;
    use features\console\CommandRegistry;
    use features\console\helpers\ControllerName;
    use features\console\helpers\ModuleName;
    use features\console\helpers\ResourceName;
    use features\console\ResourceSelector;

    final class LocateControllerCommand extends CommandContract
    {

        /**
         * The module name within the project version.
         *
         * @var ModuleName
         */
        private readonly ModuleName $moduleName;

        /**
         * The version number of the project.
         *
         * @var string
         */
        private readonly string $versionNumber;

        /**
         * The name of the project containing the module.
         *
         * @var string
         */
        private readonly string $projectName;

        /**
         * The name of controller to locate
         * @var string
         */
        private readonly string $controllerName;

        /**
         * Initializes the command with its registry and metadata.
         *
         * @param CommandRegistry $registry The command registry instance.
         */
        public function __construct(CommandRegistry $registry)
        {
            parent::__construct(
                    $registry,
                    'locate:controller',
                    'project_name@version_number@module_name@request_method',
                    'Show the full path to an existing project controllers',
                    'blog@v1@posts@get'
            );
        }

        /**
         * Executes the controller locate operation.
         *
         * Uses the {@see ModuleBuilder} to build the module and
         * {@see ControllerBuilder} to display the filesystem location of its controller.
         *
         * @return void
         */
        public function execute(): void
        {
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $module = new ProjectModuleBuilder($version, $this->moduleName);
            $controller = new ControllerBuilder($module, ControllerName::create($this->controllerName)->requestMethod);
            $controller->locate();
        }

        /**
         * Parses command arguments or prompts the user interactively.
         *
         * - If no arguments are provided, prompts the user to select a project,
         *   version, module, and request method interactively.
         * - If arguments are provided, expects the format "project@version@module@method".
         *   Splits the string into project name, version number, module name, and request method.
         *
         * @param string ...$args The command arguments (project@version@module@method).
         *
         * @return string|null A string containing "project@version@module@method" or null if skipped.
         *
         * @throws \ArgumentCountError If fewer than four arguments are provided.
         */
        public function parse(string ...$args): ?string
        {
            if (empty($args)) {
                $selector = new ResourceSelector();
                $this->projectName = $selector->selectProject();
                $this->versionNumber = $selector->selectProjectVersion();
                $this->moduleName = $selector->selectModule();
                $this->controllerName = $selector->selectController();
            } else {
                $values = explode(self::SEPARATOR, $args[0]);
                if (count($values) < 4) {
                    throw new \ArgumentCountError('At least four arguments are required.');
                }
                $this->projectName = ResourceName::create($values[0])->shortName;
                $this->versionNumber = ResourceName::create($values[1])->shortName;
                $this->moduleName = ModuleName::create($values[2]);
                $this->controllerName = ResourceName::create($values[3])->shortName;
            }
            $parameters = $this->projectName . self::SEPARATOR . $this->versionNumber;
            $parameters .= self::SEPARATOR . $this->moduleName->className;
            return $parameters . self::SEPARATOR . $this->controllerName;
        }
    }

}
