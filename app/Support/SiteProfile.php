<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Database\QueryException;

class SiteProfile
{
    public const BUNDLED_LOGO = 'brand/bani-group.webp';

    public const MAP_LINK_HOSTS = ['maps.app.goo.gl', 'maps.google.com', 'www.google.com', 'goo.gl'];

    private ?SiteSetting $settings = null;

    public function __construct(private readonly bool $loadSettings = true)
    {
        if (! $loadSettings) {
            return;
        }

        try {
            $this->settings = SiteSetting::find(1);
        } catch (QueryException) {
            // Keep navigation available on the recoverable quote error screen.
        }
    }

    public function brand(): array
    {
        return [
            'name' => $this->settings?->brand_name ?? 'Bani Group',
            'slogan' => config('bani.company_slogan'),
            'usesBundledLogo' => $this->settings === null,
            'logoUrl' => match (true) {
                $this->settings === null => asset(self::BUNDLED_LOGO),
                $this->settings->logo_file_id !== null => route('website.logo', $this->settings->logo_file_id),
                default => null,
            },
        ];
    }

    public function navigation(): array
    {
        return [
            'home' => route('home'),
            'about' => route('website.about'),
            'catalogue' => route('catalogue.index'),
            'areas' => route('website.areas'),
            'projects' => route('website.projects'),
            'posts' => route('website.posts'),
            'contact' => route('inquiries.contact'),
        ];
    }

    public function navigationChildren(): array
    {
        if (! $this->loadSettings) {
            return [];
        }

        try {
            return PublicNavigation::links();
        } catch (QueryException) {
            return [];
        }
    }

    public function contact(): array
    {
        $values = $this->editableContact();
        $hotlines = [];
        foreach ([$values['public_phone'], $values['second_phone']] as $position => $number) {
            if ($normalized = self::normalizePhone($number)) {
                $hotlines[$normalized] ??= [
                    'position' => $position + 1, 'title' => 'Hotline '.($position + 1), 'label' => $number, 'url' => 'tel:'.$normalized,
                ];
            }
        }

        $mapsUrl = self::contactUrl('maps_url', $values['maps_url']);
        $facebookUrl = self::contactUrl('facebook_url', $values['facebook_url']);

        return [
            'company_name' => $values['company_name'],
            'address' => $values['address'],
            'phone' => $values['public_phone'],
            'hotlines' => array_values($hotlines),
            'email' => self::emailAddress($values['public_email']),
            'maps_url' => $mapsUrl,
            'maps_embed_url' => $mapsUrl ? self::contactUrl('maps_embed_url', $values['maps_embed_url']) : null,
            'facebook_url' => $facebookUrl,
            'facebook_name' => $values['facebook_name'] ?: $this->brand()['name'],
            'facebook_embed_url' => $facebookUrl
                ? 'https://www.facebook.com/plugins/page.php?'.http_build_query([
                    'href' => $facebookUrl, 'width' => 240, 'height' => 180, 'small_header' => 'true', 'adapt_container_width' => 'true',
                ])
                : null,
            'zalo_url' => self::contactUrl('zalo_url', $values['zalo_url']),
            'messenger_url' => self::contactUrl('messenger_url', $values['messenger_url']),
        ];
    }

    public function editableContact(): array
    {
        return self::contactValuesFor($this->settings);
    }

    public function footerCopy(): array
    {
        return WebsiteCopy::footer($this->settings?->contact_overrides ?? []);
    }

    public function clearedContactFields(): array
    {
        return array_keys(array_filter($this->settings?->contact_overrides ?? [], fn ($value) => $value === null));
    }

    public static function contactValuesFor(?SiteSetting $settings): array
    {
        $config = config('bani.contact');
        $defaults = [
            'company_name' => $config['company_name'],
            'address' => $settings?->address ?: $config['address'],
            'public_phone' => $settings?->public_phone ?: $config['phone'],
            'second_phone' => $config['second_phone'],
            'public_email' => $settings?->public_email ?: $config['email'],
            'maps_url' => $config['maps_url'],
            'maps_embed_url' => $config['maps_embed_url'],
            'facebook_url' => $config['facebook_url'],
            'facebook_name' => $config['facebook_name'],
            'zalo_url' => $config['zalo_url'],
            'messenger_url' => $config['messenger_url'],
            'inquiry_mail_to' => config('bani.inquiry_mail_to'),
        ];

        // An absent key inherits the installed setting. A saved null disables it.
        return array_replace($defaults, array_intersect_key($settings?->contact_overrides ?? [], $defaults));
    }

    public function notificationRecipient(): ?string
    {
        return self::emailAddress($this->editableContact()['inquiry_mail_to']);
    }

    public static function normalizePhone(mixed $number): ?string
    {
        if (! is_string($number) || strlen($number) > 32 || ! preg_match('/^\+?[0-9 ().-]+$/D', $number)) {
            return null;
        }

        $normalized = preg_replace('/[^+0-9]/', '', $number);

        return preg_match('/^\+?[0-9]{7,15}$/D', $normalized) ? $normalized : null;
    }

    public static function emailAddress(mixed $value): ?string
    {
        return is_string($value) ? (filter_var($value, FILTER_VALIDATE_EMAIL) ?: null) : null;
    }

    public static function contactUrl(string $field, mixed $value): ?string
    {
        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $hosts = match ($field) {
            'maps_url' => self::MAP_LINK_HOSTS,
            'maps_embed_url' => ['www.google.com'],
            'facebook_url' => ['facebook.com', 'www.facebook.com', 'm.facebook.com'],
            'zalo_url' => ['zalo.me', 'oa.zalo.me'],
            'messenger_url' => ['m.me', 'messenger.com', 'www.messenger.com'],
            default => [],
        };
        $parts = parse_url($value);
        $host = strtolower($parts['host'] ?? '');
        $path = rtrim($parts['path'] ?? '', '/');
        if (($parts['scheme'] ?? '') !== 'https' || ! in_array($host, $hosts, true)
            || isset($parts['user']) || isset($parts['port']) || $path === '') {
            return null;
        }

        if ($field === 'maps_url' && (preg_match('~^/maps/embed(?:/|$)~', $path)
            || (in_array($host, ['www.google.com', 'goo.gl'], true) && ! preg_match('~^/maps(?:/|$)~', $path)))) {
            return null;
        }

        if ($field === 'maps_embed_url') {
            parse_str($parts['query'] ?? '', $query);
            if (($parts['path'] ?? '') !== '/maps/embed' || ! is_string($query['pb'] ?? null) || trim($query['pb']) === '') {
                return null;
            }
        }

        return $value;
    }
}
