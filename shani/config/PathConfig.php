<?php

/**
 * Description of PathConfig
 * @author goddy
 *
 * @since Apr 24, 2026 at 1:26:35 PM
 */

namespace shani\config {

    use shani\launcher\Framework;
    use shani\utils\VirtualHostMapper;

    /**
     * Defines default directory path configurations for an application.
     *
     * This class centralizes configuration of important application paths,
     * including root and storage. It ensures consistent directory structure and
     * provides sensible defaults for storage locations.
     *
     * Key features:
     * - Root directory of the application
     * - Default home path for requests to '/'
     * - Storage directories (general, protected, public)
     *
     */
    final class PathConfig
    {

        /**
         * Application root directory.
         *
         * @var string
         */
        public readonly string $root;

        /**
         * Default URI path to a home page if '/' is provided during HTTP request.
         *
         * @var string
         */
        public readonly string $homePath;

        /**
         * Application storage directory for static files.
         * Must be accessible and writable by the web server.
         *
         * @var string
         */
        public readonly string $storage;

        /**
         * Constructor for PathConfig.
         *
         * Initializes application path configuration with defaults if none are provided.
         *
         * @param VirtualHostMapper $mapper
         *     Virtual host configuration.
         *
         * @param string $versionNumber
         *     Requested version number
         *
         * @param string $homePath
         *     Default URI path to a home page if '/' is requested.
         */
        public function __construct(VirtualHostMapper $mapper, string $versionNumber, string $homePath)
        {
            $projectRoot = Framework::DIR_APPS . DIRECTORY_SEPARATOR . $mapper->projectName;
            $this->root = $projectRoot . DIRECTORY_SEPARATOR . $versionNumber;
            $this->homePath = $homePath;
            $this->storage = $projectRoot . $mapper->appStorage;
        }
    }

}
