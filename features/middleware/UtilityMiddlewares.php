<?php

/**
 * Description of UtilityMiddlewares
 * @author goddy
 *
 * @since Apr 23, 2026 at 1:42:44 PM
 */

namespace features\middleware {

    use features\exceptions\client\ClientException;
    use features\exceptions\server\ServiceUnavailableException;
    use features\utils\MediaType;
    use shani\http\enums\HttpStatus;
    use shani\http\HttpHeader;
    use shani\http\RequestRoute;
    use shani\launcher\App;

    final class UtilityMiddlewares
    {

        /**
         * Add Access-Control-Allow-Origin header to a response of the origin
         * header is in white-listed domain.
         * @param App $app Application object
         * @return void
         */
        public static function addAllowOrigin(App $app): void
        {
            $origin = $app->request->header()->getOne(HttpHeader::ORIGIN);
            if (!empty($origin) && $app->config->whitelistedDomain($origin)) {
                $app->response->header()->addIfAbsent(HttpHeader::ACCESS_CONTROL_ALLOW_ORIGIN, $origin);
            }
        }

        /**
         * A request sent by the browser before sending the actual request to verify
         * whether a server can process the incoming request.
         * @param App $app Application object
         * @param int $cacheTime Tells the browser to cache the preflight response
         * @return void
         */
        public static function preflightRequest(App $app, int $cacheTime = 86400): void
        {
            if ($app->request->method === 'options') {
                $config = $app->config->requestConfig();
                $app->response->setStatus(HttpStatus::OK)->header()->addAll([
                    HttpHeader::ACCESS_CONTROL_ALLOW_METHODS => $config->allowedMethods,
                    HttpHeader::ACCESS_CONTROL_ALLOW_HEADERS => $config->allowedHeaders,
                    HttpHeader::ACCESS_CONTROL_MAX_AGE => $cacheTime,
                    HttpHeader::ALLOW => $config->allowedMethods,
                ]);
                UtilityMiddlewares::addAllowOrigin($app);
            }
        }

        /**
         * Set client content type priority.
         * @param App $app Application object
         * @return void
         */
        public static function setProperContentType(App $app): void
        {
            //1. extension 2. accept 3. content_type 4. default
            $ext = $app->request->route()->extension;
            if ($ext !== null) {
                $app->response->header()->addOne(HttpHeader::CONTENT_TYPE, MediaType::fromExtension($ext));
                return;
            }
            $accepted = $app->request->header()->getOne(HttpHeader::ACCEPT, HttpHeader::CONTENT_TYPE);
            if ($accepted === '*/*' || $accepted === null) {
                $accepted = MediaType::TEXT_HTML;
            }
            $app->response->header()->addOne(HttpHeader::CONTENT_TYPE, MediaType::parse($accepted)[0]);
        }

        /**
         * Handle empty (/) url when user navigate to root domain.
         * @param App $app Application object
         * @return void
         */
        public static function handleEmptyurlPath(App $app): void
        {
            if ($app->request->uri->path() === '/') {
                $app->request->changeRoute(RequestRoute::fromPath($app->request->method, $app->config->pathConfig()->homePath));
            }
        }

        /**
         * Check Application running status. If the application is not running, error is thrown
         * @param App $app Application object
         * @return void
         * @throws ServiceUnavailableException
         */
        public static function checkRunningStatus(App $app): void
        {
            if (!$app->preference->vhost->getOne('running')) {
                $app->response->setStatus(HttpStatus::SERVICE_UNAVAILABLE);
                throw new ServiceUnavailableException(HttpStatus::SERVICE_UNAVAILABLE->getMessage());
            }
        }

        /**
         * Check whether the client request method is allowed by the application.
         * @param App $app Application object
         * @return void
         */
        public static function passedRequestMethodCheck(App $app): void
        {
            $config = $app->config->requestConfig();
            if (!$config->methodAllowed) {
                $app->response->header()->addIfAbsent(HttpHeader::ACCESS_CONTROL_ALLOW_METHODS, $config->allowedMethods);
                $app->response->setStatus(HttpStatus::METHOD_NOT_ALLOWED);
                throw new ClientException('Request Method not allowed');
            }
        }
    }

}
