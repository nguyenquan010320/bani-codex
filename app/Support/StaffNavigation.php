<?php

namespace App\Support;

use App\Models\Page;
use App\Models\User;
use Illuminate\Http\Request;

class StaffNavigation
{
    public static function groups(User $user, Request $request): array
    {
        $website = [];
        $operations = [];
        $admin = $user->hasRole('admin');

        if ($user->hasRole('admin', 'editor')) {
            $aboutId = Page::where('slug', Page::ABOUT_SLUG)->value('id');
            $website = [
                'home' => [
                    'label' => 'Trang chủ',
                    'url' => route('staff.website.home'),
                    'routes' => 'staff.website.home',
                    'public' => route('home'),
                    'description' => 'Tìm nơi chỉnh sửa từng khối theo thứ tự trên trang chủ.',
                ],
                'about' => [
                    'label' => 'Giới thiệu',
                    'url' => $aboutId ? ContentSection::Pages->route('edit', $aboutId) : ContentSection::Pages->route('create'),
                    'routes' => 'staff.content.pages.*',
                    'public' => route('website.about'),
                    'description' => 'Nội dung trang Giới thiệu và đoạn tóm tắt ở khối Về chúng tôi.',
                ],
                'products' => [
                    'label' => 'Sản phẩm',
                    'url' => route('staff.products.index'),
                    'routes' => 'staff.products.*',
                    'public' => route('catalogue.index'),
                    'description' => 'Ảnh bìa, mô tả, quy cách và catalogue PDF.',
                ],
            ];

            $website['image-library'] = [
                'label' => 'Thư viện ảnh',
                'url' => route('staff.image-library.index'),
                'routes' => 'staff.image-library.*',
                'description' => 'Tải và dùng lại ảnh trong các bài viết.',
            ];

            if ($admin) {
                $website['products']['secondary'] = [
                    'label' => 'Nhóm sản phẩm',
                    'url' => route('staff.categories.index'),
                    'routes' => 'staff.categories.*',
                ];
            }

            foreach ([
                'areas' => [ContentSection::Areas, 'Tên, mô tả, ảnh và thứ tự các lĩnh vực.'],
                'projects' => [ContentSection::Projects, 'Hồ sơ công trình, ảnh và lĩnh vực liên quan.'],
                'posts' => [ContentSection::Posts, 'Bài viết, ảnh đại diện và trạng thái xuất bản.'],
                'recruitment' => [ContentSection::Recruitment, 'Viết bài, cập nhật và xuất bản các vị trí tuyển dụng.'],
            ] as $key => [$section, $description]) {
                $website[$key] = [
                    'label' => $section->label(),
                    'url' => $section->route('index'),
                    'routes' => 'staff.content.'.$key.'.*',
                    'public' => route('website.'.$key),
                    'description' => $description,
                ];
            }
        }

        if ($user->hasRole('admin', 'sales')) {
            $operations['inquiries'] = [
                'label' => 'Hộp yêu cầu',
                'url' => route('staff.inquiries.index'),
                'routes' => 'staff.inquiries.*',
                'description' => 'Tiếp nhận và xử lý yêu cầu tư vấn, báo giá.',
            ];
        }

        if ($admin) {
            $website['menu'] = [
                'label' => 'Quản lý menu',
                'url' => route('staff.menu.index'),
                'routes' => 'staff.menu.*',
                'description' => 'Tên, đích đến, thứ tự và hiển thị trên thanh điều hướng.',
                'public' => route('home'),
            ];
            $website['companies'] = [
                'label' => 'Công ty thành viên',
                'url' => route('staff.companies.index'),
                'routes' => 'staff.companies.*',
                'description' => 'Tên, logo, website, thứ tự và hiển thị của công ty thành viên.',
            ];
            $website['members'] = [
                'label' => 'Đối tác chiến lược',
                'url' => route('staff.members.list'),
                'routes' => 'staff.members.*',
                'description' => 'Tên, logo, website, thứ tự và trạng thái hiển thị.',
            ];
            $website['contact'] = [
                'label' => 'Liên hệ và chân trang',
                'url' => self::settingsUrl('lien-he'),
                'routes' => 'staff.settings.*',
                'description' => 'Thông tin liên hệ, Maps, mạng xã hội và chữ ở chân trang trong Cấu hình website.',
                'public' => route('inquiries.contact'),
            ];
            $operations['users'] = [
                'label' => 'Tài khoản nội bộ',
                'url' => route('staff.users.index'),
                'routes' => 'staff.users.*',
                'description' => 'Tài khoản, vai trò và quyền truy cập quản trị.',
            ];
            $operations['email'] = [
                'label' => 'Email nhận thông báo',
                'url' => self::settingsUrl('email'),
                'routes' => 'staff.settings.*',
                'description' => 'Hộp thư nội bộ nhận yêu cầu tư vấn và báo giá.',
            ];
        }

        $groups = [];
        foreach (['Nội dung website' => $website, 'Vận hành' => $operations] as $label => $items) {
            if ($items !== []) {
                $groups[$label] = array_map(function (array $item) use ($request): array {
                    if (isset($item['secondary'])) {
                        $item['secondary']['active'] = $request->routeIs($item['secondary']['routes']);
                    }

                    return $item + ['active' => $request->routeIs($item['routes'])];
                }, $items);
            }
        }

        $emailActive = self::settingsGroup($request) === 'email';
        if ($admin && $request->routeIs('staff.settings.*')) {
            $groups['Nội dung website']['contact']['active'] = ! $emailActive;
            $groups['Vận hành']['email']['active'] = $emailActive;
        }

        return $groups;
    }

    public static function settingsGroup(Request $request): ?string
    {
        $group = $request->query('nhom');

        return in_array($group, ['doanh-nghiep', 'lien-he', 'ban-do', 'chan-trang', 'email'], true) ? $group : null;
    }

    public static function settingsUrl(?string $group): string
    {
        return route('staff.settings.edit', $group ? ['nhom' => $group] : []).match ($group) {
            'doanh-nghiep' => '#thong-tin-doanh-nghiep',
            'lien-he' => '#lien-he-cong-khai',
            'ban-do' => '#ban-do-va-mang-xa-hoi',
            'chan-trang' => '#chu-chan-trang',
            'email' => '#thong-bao-noi-bo',
            default => '',
        };
    }
}
