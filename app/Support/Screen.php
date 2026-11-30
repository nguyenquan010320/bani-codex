<?php

namespace App\Support;

use Illuminate\Support\Facades\View;
use Illuminate\View\View as BladeView;

class Screen
{
    private const BLADE_VIEWS = [
        'catalogue.index' => 'public.catalogue',
        'catalogue.show' => 'public.product-detail',
        'inquiries.form' => 'public.inquiry-form',
        'inquiries.confirmation' => 'public.inquiry-receipt',
        'staff.login' => 'admin.login',
        'staff.inquiries.index' => 'admin.inquiries.index',
        'staff.inquiries.show' => 'admin.inquiries.show',
        'staff.products.index' => 'admin.products.index',
        'staff.products.form' => 'admin.products.form',
        'staff.categories.index' => 'admin.categories.index',
    ];

    public static function render(string $name, array $data = [], bool $fallbackOnly = false): BladeView
    {
        $user = request()->user();
        $staff = $user?->hasRole('admin', 'editor', 'sales') ? $user : null;
        $isInquiryPage = str_starts_with($name, 'staff.inquiries.');

        $data += [
            'navUrls' => [
                'catalogue' => route('catalogue.index'),
                'contact' => route('inquiries.contact'),
                'staffInbox' => route('staff.home'),
                'quoteCta' => route('catalogue.index'),
            ],
            'adminNavUrls' => [
                'inbox' => route('staff.inquiries.index'),
                'home' => route('staff.home'),
                'products' => route('staff.products.index'),
                'categories' => route('staff.categories.index'),
                'login' => $staff ? null : route('staff.login'),
                'logout' => route('staff.logout'),
            ],
            'activeNav' => match ($name) {
                'catalogue.index', 'catalogue.show' => 'catalogue',
                'inquiries.form' => ($data['form']['mode'] ?? null) === 'general' ? 'contact' : 'catalogue',
                default => '',
            },
            'activeAdminNav' => $isInquiryPage ? 'inquiries' : '',
            'currentUser' => $staff ? [
                ...$staff->only(['id', 'name', 'role']),
                'roleLabel' => ['admin' => 'Quản trị viên', 'editor' => 'Biên tập viên', 'sales' => 'Kinh doanh'][$staff->role],
            ] : null,
        ];

        $fallback = 'backend.'.$name;

        return View::first($fallbackOnly ? [$fallback] : [self::BLADE_VIEWS[$name], $fallback], $data);
    }
}
