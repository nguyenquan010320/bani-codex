<?php

namespace App\Support;

class ProjectArticle
{
    private const IMAGE_MARKER = '~<figure data-project-image="([1-9][0-9]*|new-[1-9][0-9]{0,5})"(?: data-article-caption="([^"]*)")?></figure>~';

    public static function imageReferences(string $body): array
    {
        preg_match_all(self::IMAGE_MARKER, $body, $matches);

        return array_values(array_unique($matches[1]));
    }

    public static function isPendingImage(int|string $key): bool
    {
        return preg_match('/^new-[1-9][0-9]{0,5}$/D', (string) $key) === 1;
    }

    public static function imageMarker(int|string $id, string $caption = ''): string
    {
        $attribute = $caption !== '' ? ' data-article-caption="'.e($caption).'"' : '';

        return '<figure data-project-image="'.$id.'"'.$attribute.'></figure>';
    }

    public static function replaceImages(string $body, callable $render): string
    {
        return preg_replace_callback(self::IMAGE_MARKER, fn (array $match) => $render(
            $match[1], mb_substr(html_entity_decode($match[2] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'), 0, 255),
        ), $body);
    }
}
