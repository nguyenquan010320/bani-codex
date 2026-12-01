<?php

namespace App\Support;

use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Database\QueryException;

class SiteProfile
{
    private ?SiteSetting $settings = null;

    public readonly bool $hasAbout;

    public function __construct(bool $loadSettings = true)
    {
        if (! $loadSettings) {
            $this->hasAbout = false;

            return;
        }

        try {
            $this->settings = SiteSetting::find(1);
            $this->hasAbout = Page::published()->where('slug', 'gioi-thieu')->exists();
        } catch (QueryException) {
            // Keep navigation available on the recoverable quote error screen.
            $this->hasAbout = false;
        }
    }

    public function brand(): array
    {
        return [
            'name' => $this->settings?->brand_name ?? 'Bani Group',
            'usesBundledLogo' => $this->settings === null,
            'logoUrl' => match (true) {
                $this->settings === null => asset('brand/bani-group.jpg'),
                $this->settings->logo_file_id !== null => route('website.logo', $this->settings->logo_file_id),
                default => null,
            },
        ];
    }

    public function navigation(bool $onHome = false): array
    {
        $home = route('home');

        return [
            'home' => $home,
            'about' => $this->hasAbout || PublicReview::enabled() ? route('website.about') : ($onHome ? '#gioi-thieu' : $home.'#gioi-thieu'),
            'catalogue' => route('catalogue.index'),
            'areas' => route('website.areas'),
            'projects' => route('website.projects'),
            'posts' => route('website.posts'),
            'contact' => route('inquiries.contact'),
        ];
    }

    public function contact(): array
    {
        $config = config('bani.contact');
        $phone = $this->settings?->public_phone ?: $config['phone'];
        $hotlines = [];
        foreach ([$phone, $config['second_phone']] as $position => $number) {
            if (! is_string($number) || ! preg_match('/^\+?[0-9 ().-]+$/D', $number)) {
                continue;
            }

            $normalized = preg_replace('/[^+0-9]/', '', $number);
            if (preg_match('/^\+?[0-9]{7,15}$/D', $normalized)) {
                $hotlines[$normalized] ??= ['title' => 'Hotline '.($position + 1), 'label' => $number, 'url' => 'tel:'.$normalized];
            }
        }

        $mapsUrl = $this->providerUrl($config['maps_url'], ['maps.app.goo.gl', 'maps.google.com', 'www.google.com', 'goo.gl']);
        if ($mapsUrl && in_array(strtolower(parse_url($mapsUrl, PHP_URL_HOST)), ['www.google.com', 'goo.gl'], true)
            && ! preg_match('~^/maps(?:/|$)~', parse_url($mapsUrl, PHP_URL_PATH))) {
            $mapsUrl = null;
        }
        $embedUrl = $this->providerUrl($config['maps_embed_url'], ['www.google.com']);
        $facebookUrl = $this->providerUrl($config['facebook_url'], ['facebook.com', 'www.facebook.com', 'm.facebook.com']);
        $email = $this->settings?->public_email ?: $config['email'];

        return [
            'company_name' => $config['company_name'],
            'address' => $this->settings?->address ?: $config['address'],
            'phone' => $phone,
            'hotlines' => array_values($hotlines),
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ?: null,
            'maps_url' => $mapsUrl,
            'maps_embed_url' => $mapsUrl && $embedUrl && parse_url($embedUrl, PHP_URL_PATH) === '/maps/embed' ? $embedUrl : null,
            'facebook_url' => $facebookUrl,
            'facebook_name' => $config['facebook_name'] ?: 'Bani Group',
            'facebook_embed_url' => $facebookUrl
                ? 'https://www.facebook.com/plugins/page.php?'.http_build_query([
                    'href' => $facebookUrl, 'width' => 240, 'height' => 132, 'small_header' => 'true', 'adapt_container_width' => 'true',
                ])
                : null,
            'zalo_url' => $this->providerUrl($config['zalo_url'], ['zalo.me', 'oa.zalo.me']),
            'messenger_url' => $this->providerUrl($config['messenger_url'], ['m.me', 'messenger.com', 'www.messenger.com']),
        ];
    }

    private function providerUrl(mixed $value, array $hosts): ?string
    {
        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($value);
        $path = rtrim($parts['path'] ?? '', '/');
        if (($parts['scheme'] ?? '') !== 'https' || ! in_array(strtolower($parts['host'] ?? ''), $hosts, true)
            || isset($parts['user']) || isset($parts['port']) || $path === '') {
            return null;
        }

        return $value;
    }
}
