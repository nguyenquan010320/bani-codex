<?php

namespace App\Support;

use App\Models\HomeTestimonial;
use App\Models\MediaFile;
use Illuminate\Support\Facades\Schema;

final class HomeTestimonials
{
    public const LIMIT = 3;

    public static function managed(): bool
    {
        return Schema::hasTable('home_testimonials');
    }

    public static function publicCards(): array
    {
        if (self::managed() && HomeTestimonial::exists()) {
            return HomeTestimonial::published()->orderBy('position')->orderBy('id')->limit(self::LIMIT)->get()
                ->map(fn (HomeTestimonial $entry) => [
                    'quote' => $entry->quote,
                    'name' => $entry->name,
                    'role' => $entry->role,
                    'avatar' => $entry->avatar_id ? route('home.image', ['block' => 'testimonial', 'file' => $entry->avatar_id]) : null,
                ])->all();
        }

        return array_slice(config('bani.testimonials', []), 0, self::LIMIT);
    }

    public static function image(int $file, bool $staff = false): ?MediaFile
    {
        return self::managed() && HomeTestimonial::where('avatar_id', $file)->when(! $staff, fn ($query) => $query->published())->exists()
            ? MediaFile::find($file)
            : null;
    }
}
