<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

final class ArticleStyle implements AttributeSanitizerInterface
{
    public const FONTS = ['Arial', 'Times New Roman', 'Georgia'];

    public const ALIGNMENTS = ['left' => 'Căn trái', 'center' => 'Căn giữa', 'right' => 'Căn phải', 'justify' => 'Căn đều'];

    public const ALIGNABLE_ELEMENTS = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    public const MIN_SIZE = 8;

    public const MAX_SIZE = 72;

    public const COLORS = [
        '#000000' => 'Đen', '#475569' => 'Xám', '#0b3326' => 'Xanh Bani', '#08704b' => 'Xanh lá',
        '#155e75' => 'Xanh ngọc', '#1d4ed8' => 'Xanh dương', '#6b21a8' => 'Tím', '#9d174d' => 'Hồng đậm',
        '#b91c1c' => 'Đỏ', '#c2410c' => 'Cam đậm', '#92610c' => 'Vàng đồng', '#78350f' => 'Nâu',
    ];

    public function getSupportedElements(): array
    {
        return ['span', ...self::ALIGNABLE_ELEMENTS];
    }

    public function getSupportedAttributes(): array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        // Rebuild each declaration from known values, never pass through source CSS.
        $styles = [];
        foreach (explode(';', $value) as $declaration) {
            [$name, $raw] = array_map('trim', explode(':', $declaration, 2) + [1 => '']);
            $name = strtolower($name);
            if ($element !== 'span') {
                $align = strtolower($raw);
                if ($name === 'text-align' && isset(self::ALIGNMENTS[$align])) {
                    $styles[$name] = 'text-align: '.$align;
                }

                continue;
            }

            $safe = match ($name) {
                'font-family' => $this->family($raw),
                'font-size' => preg_match('/^(\d{1,2})pt$/iD', $raw, $m)
                    && $m[1] >= self::MIN_SIZE && $m[1] <= self::MAX_SIZE ? (int) $m[1].'pt' : null,
                'color' => $this->color($raw),
                default => null,
            };
            if ($safe !== null) {
                $styles[$name] = $name.': '.$safe;
            }
        }

        return $styles ? implode('; ', $styles) : null;
    }

    private function family(string $value): ?string
    {
        foreach (self::FONTS as $font) {
            if (strcasecmp(trim($value, "\"'"), $font) === 0) {
                return $font;
            }
        }

        return null;
    }

    private function color(string $value): ?string
    {
        if (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/iD', $value, $rgb)) {
            $value = sprintf('#%02x%02x%02x', $rgb[1], $rgb[2], $rgb[3]);
        }

        return isset(self::COLORS[strtolower($value)]) ? strtolower($value) : null;
    }
}
