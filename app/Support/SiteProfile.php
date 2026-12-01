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
            'about' => $this->hasAbout ? route('website.about') : ($onHome ? '#gioi-thieu' : $home.'#gioi-thieu'),
            'catalogue' => route('catalogue.index'),
            'areas' => route('website.areas'),
            'projects' => route('website.projects'),
            'posts' => route('website.posts'),
            'contact' => route('inquiries.contact'),
        ];
    }

    public function contact(): array
    {
        return $this->settings ? [
            'address' => $this->settings->address,
            'phone' => $this->settings->public_phone,
            'email' => $this->settings->public_email,
        ] : config('bani.contact');
    }
}
