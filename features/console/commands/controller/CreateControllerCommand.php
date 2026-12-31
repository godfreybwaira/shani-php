<?php

/**
 * Command to create a new project controller.
 *
 * This command generates a controller inside a specified module of a project version.
 * Alongside the controller, it also scaffolds its associated service, DTO, entity,
 * view, and language file. It can be executed interactively (via console prompts)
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
    use features\console\helpers\ModuleName;
    use features\console\helpers\ResourceName;
    use features\console\printer\ConsoleIO;
    use features\console\ResourceSelector;

    final class CreateControllerCommand extends CommandContract
    {

        /**
         * The name of the project where the controller will be created.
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
         * The module name within the project version.
         *
         * @var ModuleName
         */
        private readonly ModuleName $moduleName;

        /**
         * The HTTP request method associated with the controller (e.g., GET, POST).
         *
         * @var array
         */
        private readonly array $requestMethods;

        /**
         * Default request methods if none is provided
         */
        public const DEFAULT_METHODS = ['GET', 'POST', 'DELETE', 'PUT'];

        /**
         * Initializes the command with its registry and metadata.
         *
         * @param CommandRegistry $registry The command registry instance.
         */
        public function __construct(CommandRegistry $registry)
        {
            parent::__construct(
                    $registry,
                    'create:controller',
                    'project_name@version_number@module_name[@request_methods]',
                    'Create a new project controller. It is skipped if exists.'
                    . 'You can optionally choose more than one request method by separating them with a comma.',
                    'blog@v1@posts@get,patch,delete'
            );
        }

        /**
         * Executes the controller creation operation.
         *
         * Uses the {@see ModuleBuilder} to build the module and
         * {@see ControllerBuilder} to generate the new controller and its
         * associated resources. The result is logged in the registry.
         *
         * @return void
         */
        public function execute(): void
        {
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $module = new ProjectModuleBuilder($version, $this->moduleName);
            foreach ($this->requestMethods as $method) {
                $controller = new ControllerBuilder($module, $method);
                $controller->build(fn($s) => $this->registry->addResult($s));
            }
        }

        private static function deserializeRequestMethods(?string $methods): array
        {
            if (empty($methods)) {
                return self::DEFAULT_METHODS;
            }
            if (preg_match('/^[a-z]+(,[a-z]+)*$/i', $methods) === 1) {
                return explode(',', $methods);
            }
            throw new \RuntimeException('Valid request methods should contains a-z letters and separated by comma if there is more than one method.');
        }

        /**
         * Parses command arguments or prompts the user interactively.
         *
         * - If no arguments are provided, prompts the user to select a project,
         *   version, and module interactively, then asks for the request method.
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
            $methods = null;
            if (empty($args)) {
                $selector = new ResourceSelector();
                $this->projectName = $selector->selectProject();
                $this->versionNumber = $selector->selectProjectVersion();
                $this->moduleName = $selector->selectModule();
                $methods = ConsoleIO::read('Enter request methods (Press ENTER to skip):', fn($s) => true);
            } else {
                $values = explode(self::SEPARATOR, $args[0]);
                if (count($values) < 3) {
                    throw new \ArgumentCountError('At least three arguments are required.');
                }
                $this->projectName = ResourceName::create($values[0])->shortName;
                $this->versionNumber = ResourceName::create($values[1])->shortName;
                $this->moduleName = ModuleName::create($values[2]);
                $methods = $values[3] ?? null;
            }
            $this->requestMethods = self::deserializeRequestMethods($methods);
            $parameters = $this->projectName . self::SEPARATOR . $this->versionNumber;
            $parameters .= self::SEPARATOR . $this->moduleName->originalValue . self::SEPARATOR;
            return $parameters . implode(',', $this->requestMethods);
        }
    }

}
