<?php

declare(strict_types=1);

namespace Lettr;

use Lettr\Exceptions\InvalidValueException;

/**
 * How long the client waits for the API.
 *
 * Both limits apply to each HTTP request on its own. A call that is retried
 * after a rate-limit 429 (see {@see RetryConfig}) starts every attempt with a
 * fresh timeout, and the waits between attempts are not counted.
 *
 * A request that runs out of time throws {@see Exceptions\TransporterException}.
 */
final readonly class TimeoutConfig
{
    /**
     * @param  float  $timeout  Longest a whole request may take, in seconds,
     *                          including connecting.
     * @param  float  $connectTimeout  Longest to wait for the connection, in seconds.
     *
     * @throws InvalidValueException when a value is not greater than zero.
     */
    public function __construct(
        public float $timeout = 30.0,
        public float $connectTimeout = 10.0,
    ) {
        // Guzzle reads 0 as "wait forever", so it is rejected, not passed on.
        if (! ($timeout > 0)) {
            throw new InvalidValueException('timeout must be greater than zero.');
        }

        if (! ($connectTimeout > 0)) {
            throw new InvalidValueException('connectTimeout must be greater than zero.');
        }
    }

    public static function default(): self
    {
        return new self;
    }
}
