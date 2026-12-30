<?php

namespace apps\demo\v1\modules\users\logic\controllers {

    use features\attributes\security\AuthenticationCheck;
    use features\attributes\security\PermissionCheck;
    use features\ds\map\ReadMap;
    use gui\WebUIBuilder;
    use shani\launcher\App;

    final class DeleteUsers
    {

        private readonly App $app;

        public function __construct(App $app)
        {
            $this->app = $app;
        }

        #[AuthenticationCheck(exempted: true)]
        #[PermissionCheck(exempted: true)]
        public function index(): WebUIBuilder
        {
            $data = new ReadMap([
                'name' => get_current_user(),
                'title' => 'developer'
            ]);

            $builder = new WebUIBuilder($this->app, $data);
            $builder->title('Users')
            ->description('Description of Users')
            ->attr->addOne('name', $data->getOne('name'));

            return $builder;
        }
    }

}

