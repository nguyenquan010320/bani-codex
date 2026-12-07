<?php

namespace App\Support;

use App\Models\BusinessArea;
use App\Models\HomePageSetting;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

enum HomeFeaturedSection: string
{
    public const LIMIT = 3;

    case Products = 'san-pham';
    case Projects = 'du-an';
    case Posts = 'tin-tuc';

    public function model(): string
    {
        return match ($this) {
            self::Products => Product::class,
            self::Projects => Project::class,
            self::Posts => Post::class,
        };
    }

    public function published(): Builder
    {
        return $this->model()::published();
    }

    public function field(): string
    {
        return 'featured_'.str_replace('-', '_', $this->value);
    }

    public function saved(?HomePageSetting $settings): array
    {
        return $settings?->featured_items[$this->value] ?? [];
    }

    public function selectionLimit(array $saved): int
    {
        if ($this !== self::Projects) {
            return self::LIMIT;
        }

        $eligibleAreas = BusinessArea::published()->whereHas('projects', fn ($projects) => $projects->published())->count();

        return max(self::LIMIT, count($saved), $eligibleAreas);
    }

    public function formOptions(array $saved): array
    {
        $label = $this === self::Products ? 'name' : 'title';
        $options = $this->published()->orderBy($label)->orderBy('id')->pluck($label, 'id')->all();
        $missing = array_diff($saved, array_keys($options));
        if ($missing !== []) {
            $old = $this->model()::whereKey($missing)->pluck($label, 'id');
            foreach ($missing as $id) {
                $options[$id] = $old->has($id) ? $old[$id].' · Không còn công khai' : "Mục #$id · Đã bị xóa";
            }
        }

        return ['items' => $options, 'hasUnavailable' => $missing !== [], 'limit' => $this->selectionLimit($saved)];
    }

    public static function ordered(Builder $query, array $saved, ?Collection $automatic = null): Collection
    {
        // The first three automatic records suffice to fill any slots left by the selected records.
        $automatic ??= (clone $query)->limit(self::LIMIT)->get();
        if ($saved === []) {
            return $automatic;
        }

        $published = (clone $query)->whereKey($saved)->get()->keyBy('id');

        return collect($saved)->map(fn ($id) => $published->get($id))->filter()
            ->concat($automatic)->unique('id')->take(self::LIMIT)->values();
    }
}
