<?php

/**
 * Command to create a new entity (model) within a project module.
 *
 * This command generates a custom entity and its associated Data Transfer Object (DTO)
 * inside a specified module of a project version. It can be executed interactively
 * (via console prompts) or by passing arguments directly in the format
 * "project@version@module".
 *
 * @author goddy
 * @created May 3, 2026 at 8:59:28 PM
 */

namespace features\console\commands\entity {

    use features\console\builders\EntityBuilder;
    use features\console\builders\ProjectBuilder;
    use features\console\builders\ProjectModuleBuilder;
    use features\console\builders\ProjectVersionBuilder;
    use features\console\CommandContract;
    use features\console\CommandRegistry;
    use features\console\helpers\ModuleName;
    use features\console\helpers\ResourceName;
    use features\console\ResourceSelector;

    final class CreateEntityCommand extends CommandContract
    {

        /**
         * The name of the project where the entity will be created.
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
         * Module entity name.
         *
         * @var string
         */
        private readonly string $entityName;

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
                    'create:entity',
                    'project_name@version_number@module_name[@entity_name]',
                    'Create a custom entity and its associated DTO. If no entity name provided, module name will be used instead.',
                    'blog@v1@posts'
            );
        }

        /**
         * Executes the entity creation operation.
         *
         * Uses the {@see ModuleBuilder} to build the module and
         * {@see EntityBuilder} to generate the new entity and its DTO.
         * The result is logged in the registry.
         *
         * @return void
         */
        public function execute(): void
        {
            $project = ProjectBuilder::fromName($this->projectName);
            $version = new ProjectVersionBuilder($project, $this->versionNumber);
            $module = new ProjectModuleBuilder($version, $this->moduleName);
            $entity = new EntityBuilder($module, $this->entityName);
            $entity->build(fn($s) => $this->registry->addResult($s));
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
                $this->entityName = ConsoleIO::read('Enter entity name:', fn(string $s) => strlen(trim($s)) > 0);
            } else {
                $values = explode(self::SEPARATOR, $args[0]);
                if (count($values) < 3) {
                    throw new \ArgumentCountError('At least three arguments are required.');
                }
                $this->projectName = ResourceName::create($values[0])->shortName;
                $this->versionNumber = ResourceName::create($values[1])->shortName;
                $this->moduleName = ModuleName::create($values[2]);
                $this->entityName = ResourceName::create($values[3] ?? $this->moduleName->className)->longName;
            }
            $parameters = $this->projectName . self::SEPARATOR . $this->versionNumber;
            $parameters .= self::SEPARATOR . $this->moduleName->originalValue;
            return $parameters . self::SEPARATOR . $this->entityName;
        }
    }

}
