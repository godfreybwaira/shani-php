<?php

/**
 * Description of IPRateLimit
 *
 * @author goddy
 * @since v1.0: Nov 30, 2026 at 5:18:49 PM
 */

namespace features\attributes\security {

    use features\exceptions\client\TooManyRequestsException;
    use shani\contracts\AttributeInterface;
    use shani\launcher\App;

    /**
     * Enforces a time-windowed request quota on classes or methods using session storage.
     *
     * Tracks request counts and window timestamps inside the `ip_rate_limit` session
     * container and throws {@see TooManyRequestsException} when the allowed quota is reached.
     */
    #[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
    final class IPRateLimiter implements AttributeInterface
    {

        /**
         * Maximum number of requests permitted within a single rate-limit window.
         */
        private readonly int $maxRequests;

        /**
         * Duration of the rate-limit window and retry cooldown in seconds.
         */
        private readonly int $retryAfter;

        /**
         * Initializes the rate-limit attribute configuration.
         *
         * @param int $maxRequests Maximum allowed requests per window (must be greater than or equal to 1).
         * @param int $retryAfter Window length in seconds before resetting the counter; defaults to 60.
         */
        public function __construct(int $maxRequests, int $retryAfter = 60)
        {
            $this->maxRequests = $maxRequests;
            $this->retryAfter = $retryAfter;
        }

        /**
         * Evaluates the current session's request count and updates window state.
         *
         * Resets the window when elapsed time reaches or exceeds {@see $retryAfter}, increments
         * the counter when within quota, or throws an exception when the limit is exceeded.
         *
         * @param App $app Application instance providing access to the active session container.
         * @return void
         * @throws TooManyRequestsException When requests within the active window reach {@see $maxRequests}.
         */
        #[\Override]
        public function execute(App $app): void
        {
            $cache = $app->session->container('ip_rate_limit');
            $now = time();

            $counter = (int) $cache->getOne('counter', 0);
            $prevTime = (int) $cache->getOne('prev_req_time', $now);

            // Initialize window start on first request
            if ($prevTime === $now) {
                $cache->addOne('prev_req_time', $now);
            }
            $elapsed = $now - $prevTime;

            // Window expired: start a new window with this request counted as #1
            if ($elapsed >= $this->retryAfter) {
                $cache->addOne('prev_req_time', $now)->addOne('counter', 1);
                return;
            }

            // Still inside active window: check quota
            if ($counter >= $this->maxRequests) {
                $waitSeconds = max(1, $this->retryAfter - $elapsed);
                throw new TooManyRequestsException('Retry after ' . $waitSeconds . ' seconds');
            }

            // Increment counter safely with explicit parentheses
            $cache->updateValue('counter', static fn(mixed $val): int => ((int) ($val ?? 0)) + 1);
        }
    }

}