<?php

namespace apps\demo\v1\middlewares {

    use shani\launcher\App;
    use features\middleware\MiddlewareHandlerInterface;

    final class CustomMiddlewareHandler implements MiddlewareHandlerInterface
    {

        private readonly App $app;

        public function __construct(App $app)
        {
            $this->app = $app;
        }

        #[\Override]
        public function afterResponse(): void
        {
            //TODO
        }

        #[\Override]
        public function preRequest(): void
        {
            //TODO
        }

        #[\Override]
        public function preResponse(): void
        {
            //TODO
        }
    }

}

