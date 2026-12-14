<?php

namespace App\Support;

use App\Models\MemberCompany;
use Illuminate\Database\Eloquent\Builder;

enum CompanyDirectory: string
{
    case Members = 'company';
    case Partners = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::Members => 'Công ty thành viên',
            self::Partners => 'Đối tác chiến lược',
        };
    }

    public function itemName(): string
    {
        return match ($this) {
            self::Members => 'công ty thành viên',
            self::Partners => 'đối tác',
        };
    }

    public function routeName(string $action): string
    {
        $prefix = $this === self::Members ? 'companies' : 'members';

        return 'staff.'.$prefix.'.'.$action;
    }

    public function query(): Builder
    {
        return MemberCompany::where('directory', $this->value);
    }

    public function publicCards(): array
    {
        $cards = $this->query()->visible()->orderByRaw('COALESCE(sort_order, id)')->orderBy('id')->get()
            ->map(fn (MemberCompany $member) => [
                'name' => $member->name,
                'url' => $member->website_url,
                'logo' => $member->logo_file_id
                    ? route('website.members.logo', ['member' => $member, 'file' => $member->logo_file_id])
                    : null,
            ])->all();

        return $cards ?: $this->legacyCards();
    }

    public function hasPublicEntries(): bool
    {
        return $this->query()->visible()->exists() || $this->legacyCards() !== [];
    }

    private function legacyCards(): array
    {
        if ($this !== self::Members) {
            return [];
        }

        $cards = config('bani.member_companies', []);

        // Use pre-existing approved configuration until the directory is managed in admin.
        return $cards && ! $this->query()->exists() ? $cards : [];
    }
}
