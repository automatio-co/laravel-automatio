<?php

namespace Automatio\Laravel;

use Automatio\AutomatioException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Sends the requests with Laravel's own HTTP client, so Http::fake(), events and Telescope see them.
 */
class HttpTransport
{
    /**
     * @param  array<string, string>  $headers
     * @return array{0: int, 1: string}
     */
    public function __invoke(string $method, string $url, array $headers, ?string $body, int $timeout): array
    {
        $request = Http::withHeaders($headers)->withoutRedirecting()->connectTimeout(10)->timeout($timeout);
        if ($body !== null) {
            $request->withBody($body, 'application/json');
        }
        try {
            $response = $request->send($method, $url);
        } catch (ConnectionException $e) {
            throw new AutomatioException('Automatio could not be reached: '.$e->getMessage(), 0, '', $e);
        }

        return [$response->status(), $response->body()];
    }
}
