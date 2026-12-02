<?php

namespace App\Support;

use App\Models\HomePageSetting;

class WebsiteCopy
{
    public static function home(string $brand, ?HomePageSetting $settings): array
    {
        return array_map(
            fn (array $fields) => self::describe($fields, $settings?->copy_overrides ?? [], [':brand' => $brand]),
            config('bani-copy.home'),
        );
    }

    public static function footer(array $overrides = []): array
    {
        [$first, $second] = config('bani.company_slogan');

        return self::describe(config('bani-copy.footer'), $overrides, [':slogan_first' => $first, ':slogan_second' => $second]);
    }

    public static function rules(array $fields): array
    {
        return array_map(fn (array $field) => ['nullable', 'string', 'max:'.$field['max']], $fields);
    }

    public static function merge(array $fields, array $stored, array $data): array
    {
        foreach (array_intersect_key($data, $fields) as $key => $value) {
            if ($value === null || $value === $fields[$key]['default']) {
                unset($stored[$key]);
            } else {
                $stored[$key] = $value;
            }
        }

        return $stored;
    }

    private static function describe(array $definitions, array $overrides, array $tokens): array
    {
        $fields = [];
        foreach ($definitions as $key => [$label, $default, $max]) {
            $default = strtr($default, $tokens);
            $value = $overrides[$key] ?? $default;
            $fields[$key] = [
                'label' => $label, 'default' => $default, 'value' => $value, 'max' => $max,
                'mobile' => $value === $default ? ($definitions[$key][3] ?? null) : null,
            ];
        }

        return $fields;
    }
}
