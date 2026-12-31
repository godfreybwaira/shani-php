<?php

/**
 * Description of LightBuilderInterface
 * @author goddy
 *
 * @since May 2, 2026 at 2:42:51 PM
 */

namespace features\console\builders {

    interface LightBuilderInterface
    {

        /**
         * Check if the resource exists
         * @return bool True if exists, false otherwise.
         */
        public function exists(): bool;

        /**
         * Get the resource name
         * @return string Name of the resource
         */
        public function getName(): string;

        /**
         * Get the path to a storage location of the resource.
         * @return string Path to a resource.
         */
        public function getLocation(): string;

        /**
         * Delete the existing resource, if not found nothing happens.
         * @param \Closure $progressTracker A callback that will track the status of each operation
         * @return bool True on success, false otherwise
         */
        public function delete(\Closure $progressTracker): bool;

        /**
         * Get the project builder object associated with this object
         * @return ProjectBuilder   Project builder object
         */
        public function getProject(): ProjectBuilder;

        /**
         * Build the resource if it does not exists. If it does, nothing will be done.
         *
         * @param \Closure $progressTracker A callback that will track the status of each operation
         *
         * @return void
         */
        public function build(\Closure $progressTracker): void;

        /**
         * Locate a resource absolute path on disk
         * @return void
         */
        public function locate(): void;
    }

}
