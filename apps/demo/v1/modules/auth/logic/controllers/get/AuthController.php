<?php

/**
 * Description of AuthController
 * @author goddy
 *
 * @since Mar 18, 2026 at 10:52:52 AM
 */

namespace apps\demo\v1\modules\auth\logic\controllers\get {

    use features\attributes\security\AuthenticationCheck;
    use features\attributes\security\IPRateLimiter;
    use features\attributes\security\PermissionCheck;
    use features\webhook\WebhookManager;
    use gui\WebUIBuilder;
    use shani\http\enums\HttpStatus;
    use shani\launcher\App;

    #[AuthenticationCheck(exempted: true)]
    #[PermissionCheck(exempted: true)]
    final class AuthController
    {

        private readonly App $app;

        public function __construct(App $app)
        {
            $this->app = $app;
        }

        #[IPRateLimiter(maxRequests: 1000, retryAfter: 50)]
        public function login(): WebUIBuilder
        {
            $builder = new WebUIBuilder($this->app);
            $builder->description('Shani web framework')->title('Login');
            return $builder;
        }

        public function a()
        {
            $this->app->event->on('click', function ($data) {

            });
            $this->app->event->off('click');
            $this->app->event->trigger('click', $data);

            $payment = new PaymentCompletedWebhook([
                'tanxId' => 344,
                'status' => 'PAID'
            ]);
            $wh = new WebhookManager($payment, maxRetries: 2, timeout: 10);
            $wh->post(url: $url, callback: fn(HttpStatus $status) => $status === HttpStatus::OK);
        }
    }

}
