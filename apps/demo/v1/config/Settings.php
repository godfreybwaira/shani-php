<?php

namespace apps\demo\v1\config {

    use shani\config\PathConfig;
    use shani\contracts\BasicConfiguration;
    use features\middleware\MiddlewareHandlerInterface;
    use apps\demo\v1\middlewares\CustomMiddlewareHandler;
    use shani\launcher\App;

    final class Settings extends BasicConfiguration
    {

        private readonly PathConfig $pathConfig;
        private readonly CustomMiddlewareHandler $middleware;

        public function __construct(App $app)
        {
            parent::__construct($app);
        }

        #[\Override]
        public function pathConfig(): PathConfig
        {
            return $this->pathConfig ??= new PathConfig(
                    mapper: $this->app->preference->mapper,
                    versionNumber: $this->app->preference->versionNumber,
                    homePath: '/users'
            );
        }

        #[\Override]
        public function isAsync(): bool
        {
            return $this->app->request->header()->getOne('X-Request-Mode') === 'async';
        }

        #[\Override]
        public function getMiddlewareHandler(): ?MiddlewareHandlerInterface
        {
            return $this->middleware ??= new CustomMiddlewareHandler($this->app);
        }
    }

}

