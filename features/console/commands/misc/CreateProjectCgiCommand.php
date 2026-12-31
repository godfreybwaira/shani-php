<?php

/**
 * Create project cgi configuration files
 * @author goddy
 *
 * @since v1.0: Dec 2, 2026 at 2:56:05 PM
 */

namespace features\console\commands\misc {

    use features\console\builders\CGIBuilder;
    use features\console\builders\ProjectBuilder;
    use features\console\CommandContract;
    use features\console\CommandRegistry;
    use features\console\helpers\ResourceName;
    use features\console\ResourceSelector;

    final class CreateProjectCgiCommand extends CommandContract
    {

        private readonly string $projectName;

        /**
         * Constructor.
         *
         * Registers the command with the given registry.
         *
         * @param CommandRegistry $registry The command registry instance.
         */
        public function __construct(CommandRegistry $registry)
        {
            parent::__construct($registry, 'create:cgi', 'project_name', 'Create project cgi configuration files', 'demo');
        }

        #[\Override]
        public function execute(): void
        {
            $cgi = new CGIBuilder(ProjectBuilder::fromName($this->projectName));
            $cgi->build(fn($s) => $this->registry->addResult($s));
        }

        #[\Override]
        public function parse(string ...$args): ?string
        {
            if (empty($args)) {
                $selector = new ResourceSelector();
                $this->projectName = $selector->selectProject(true);
            } else {
                $values = explode(self::SEPARATOR, $args[0]);
                if (count($values) < 1) {
                    throw new \ArgumentCountError('At least one argument is required.');
                }
                $this->projectName = ResourceName::create($values[0])->shortName;
            }
            return $this->projectName;
        }
    }

}
