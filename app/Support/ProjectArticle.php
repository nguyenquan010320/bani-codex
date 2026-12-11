<?php

namespace App\Support;

class ProjectArticle
{
    private const IMAGE_MARKER = '~<figure data-project-image="([1-9][0-9]*|new-[1-9][0-9]{0,5})"></figure>~';

    public static function imageReferences(string $body): array
    {
        preg_match_all(self::IMAGE_MARKER, $body, $matches);

        return array_values(array_unique($matches[1]));
    }

    public static function isPendingImage(int|string $key): bool
    {
        return preg_match('/^new-[1-9][0-9]{0,5}$/D', (string) $key) === 1;
    }

    public static function imageMarker(int|string $id): string
    {
        return '<figure data-project-image="'.$id.'"></figure>';
    }

    public static function replaceImages(string $body, callable $render): string
    {
        return preg_replace_callback(self::IMAGE_MARKER, fn (array $match) => $render($match[1]), $body);
    }
}
