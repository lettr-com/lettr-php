<?php

declare(strict_types=1);

use GuzzleHttp\Client as GuzzleClient;
use Lettr\Client;
use Lettr\Exceptions\InvalidValueException;
use Lettr\Exceptions\TransporterException;
use Lettr\Lettr;
use Lettr\TimeoutConfig;

/**
 * The timeouts the client handed to Guzzle.
 *
 * @return array{timeout: mixed, connect_timeout: mixed}
 */
function guzzleTimeouts(Client $client): array
{
    $guzzle = (new ReflectionProperty(Client::class, 'httpClient'))->getValue($client);

    /** @var array<string, mixed> $config */
    $config = (new ReflectionProperty(GuzzleClient::class, 'config'))->getValue($guzzle);

    return ['timeout' => $config['timeout'], 'connect_timeout' => $config['connect_timeout']];
}

test('defaults to 30 seconds per request and 10 seconds to connect', function (): void {
    expect(guzzleTimeouts(new Client('key')))->toBe(['timeout' => 30.0, 'connect_timeout' => 10.0]);
});

test('passes custom timeouts to the HTTP client', function (): void {
    $client = new Client('key', timeout: new TimeoutConfig(timeout: 5, connectTimeout: 1.5));

    expect(guzzleTimeouts($client))->toBe(['timeout' => 5.0, 'connect_timeout' => 1.5]);
});

test('Lettr::client() forwards the timeouts', function (): void {
    $lettr = Lettr::client('key', timeout: new TimeoutConfig(timeout: 5, connectTimeout: 2));

    /** @var Client $client */
    $client = (new ReflectionProperty(Lettr::class, 'client'))->getValue($lettr);

    expect(guzzleTimeouts($client))->toBe(['timeout' => 5.0, 'connect_timeout' => 2.0]);
});

test('rejects a timeout that is not greater than zero', function (float $value): void {
    expect(fn () => new TimeoutConfig(timeout: $value))->toThrow(InvalidValueException::class, 'timeout must be')
        ->and(fn () => new TimeoutConfig(connectTimeout: $value))->toThrow(InvalidValueException::class, 'connectTimeout must be');
})->with([0.0, -1.0, NAN]);

test('a request that runs out of time throws TransporterException', function (): void {
    // Accepts the connection but never answers.
    $server = stream_socket_server('tcp://127.0.0.1:0');
    assert($server !== false);

    $client = new Client('key', timeout: new TimeoutConfig(timeout: 0.2));
    $startedAt = microtime(true);

    try {
        expect(fn () => $client->get('http://'.stream_socket_get_name($server, false).'/'))
            ->toThrow(TransporterException::class);
    } finally {
        fclose($server);
    }

    expect(microtime(true) - $startedAt)->toBeLessThan(5.0);
});
