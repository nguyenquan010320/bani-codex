<?php

namespace App\Support;

use Illuminate\Support\Facades\View;
use Illuminate\View\View as BladeView;

class Screen
{
    private const BLADE_VIEWS = [
        'home' => 'public.home',
        'website.areas' => 'public.areas',
        'website.posts' => 'public.posts',
        'website.about' => 'public.content.about',
        'website.search' => 'public.search',
        'website.index' => 'public.content.index',
        'website.article' => 'public.content.article',
        'staff.dashboard' => 'admin.dashboard',
        'staff.image-library' => 'admin.image-library',
        'staff.website.home' => 'admin.website-home',
        'staff.content.index' => 'admin.content.index',
        'staff.content.form' => 'admin.content.form',
        'staff.settings' => 'admin.settings',
        'staff.menu.index' => 'admin.menu.index',
        'staff.menu.form' => 'admin.menu.form',
        'staff.members.index' => 'admin.members.index',
        'staff.members.form' => 'admin.members.form',
        'staff.users.index' => 'admin.users.index',
        'staff.users.form' => 'admin.users.form',
        'catalogue.index' => 'public.catalogue',
        'catalogue.show' => 'public.product-detail',
        'inquiries.form' => 'public.inquiry-form',
        'inquiries.confirmation' => 'public.inquiry-receipt',
        'staff.login' => 'admin.login',
        'staff.inquiries.index' => 'admin.inquiries.index',
        'staff.inquiries.show' => 'admin.inquiries.show',
        'staff.products.index' => 'backend.staff.products.index',
        'staff.products.form' => 'backend.staff.products.form',
        'staff.categories.index' => 'backend.staff.categories.index',
    ];

    public static function render(string $name, array $data = []): BladeView
    {
        $user = request()->user();
        $staff = $user?->hasRole('admin', 'editor', 'sales') ? $user : null;
        $profile = app(SiteProfile::class);
        $roles = ['admin' => 'Quản trị viên', 'editor' => 'Biên tập viên', 'sales' => 'Kinh doanh'];

        $data += [
            'siteBrand' => $profile->brand(),
            'roleLabels' => $roles,
            'statusLabels' => ['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'],
            'navUrls' => $profile->navigation(),
            'adminNavUrls' => [
                'inbox' => route('staff.inquiries.index'),
                'home' => route('staff.home'),
                'logout' => route('staff.logout'),
            ],
            'staffNavigation' => $staff && str_starts_with($name, 'staff.') ? StaffNavigation::groups($staff, request()) : [],
            'activeNav' => match ($name) {
                'home' => 'home',
                'catalogue.index', 'catalogue.show' => 'catalogue',
                'inquiries.form' => ($data['form']['mode'] ?? null) === 'general' ? 'contact' : 'catalogue',
                default => '',
            },
            'currentUser' => $staff ? [
                ...$staff->only(['id', 'name', 'role']),
                'roleLabel' => $roles[$staff->role],
            ] : null,
        ];

        return View::make(self::BLADE_VIEWS[$name], $data);
    }
}
