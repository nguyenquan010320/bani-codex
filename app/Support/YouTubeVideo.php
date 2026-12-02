<?php

namespace App\Support;

class YouTubeVideo
{
    public static function id(string $url): ?string
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        if (strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $path = $parts['path'] ?? '';
        $host = strtolower($parts['host'] ?? '');
        $id = null;

        if ($host === 'youtu.be') {
            preg_match('~^/([^/]+)/?$~D', $path, $match);
            $id = $match[1] ?? null;
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            if ($path === '/watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = $query['v'] ?? null;
            } else {
                preg_match('~^/(?:embed|shorts|live)/([^/]+)/?$~D', $path, $match);
                $id = $match[1] ?? null;
            }
        } elseif (in_array($host, ['youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            preg_match('~^/embed/([^/]+)/?$~D', $path, $match);
            $id = $match[1] ?? null;
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) ? $id : null;
    }

    public static function watch(string $id): string
    {
        return 'https://www.youtube.com/watch?v='.$id;
    }

    public static function embed(string $id): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$id;
    }
}
