<?php

namespace App\Http;

use InvalidArgumentException;

final class CanonicalUrl
{
    private readonly string $base;

    public function __construct()
    {
        $parts = parse_url(trim((string) config('app.url')));
        if (empty($parts['host']) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))) {
            throw new InvalidArgumentException('APP_URL must be an absolute HTTP(S) site URL without credentials, query or fragment.');
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $this->base = 'https://'.$parts['host'].$port.rtrim($parts['path'] ?? '', '/');
    }

    /** @param array<string, int|string> $parameters */
    public function route(string $name, array $parameters = []): string
    {
        return $this->base.route($name, $parameters, absolute: false);
    }

    public function category(string $slug): string
    {
        return $this->route('home').'?category='.rawurlencode($slug);
    }

    public function story(string $slug): string
    {
        return $this->route('story', ['post' => $slug]);
    }
}
