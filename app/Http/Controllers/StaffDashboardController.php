<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Product;
use App\Support\ContentSection;
use App\Support\Screen;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $links = [];

        if ($user->hasRole('admin', 'sales')) {
            $links[] = [
                'title' => 'Hộp yêu cầu',
                'url' => route('staff.inquiries.index'),
                'detail' => Inquiry::visibleTo($user)->where('status', 'new')->count().' yêu cầu mới',
            ];
        }
        if ($user->hasRole('admin', 'editor')) {
            $links[] = [
                'title' => 'Sản phẩm',
                'url' => route('staff.products.index'),
                'detail' => Product::where('status', 'draft')->count().' sản phẩm nháp',
            ];
            foreach (ContentSection::cases() as $section) {
                $links[] = ['title' => $section->label(), 'url' => $section->route('index')];
            }
        }
        if ($user->hasRole('admin')) {
            $links[] = ['title' => 'Nhóm sản phẩm', 'url' => route('staff.categories.index')];
            $links[] = ['title' => 'Cấu hình website', 'url' => route('staff.settings.edit')];
            $links[] = ['title' => 'Công ty thành viên', 'url' => route('staff.members.index')];
            $links[] = ['title' => 'Tài khoản nội bộ', 'url' => route('staff.users.index')];
        }

        return Screen::render('staff.dashboard', compact('links'));
    }
}
