<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Product;
use App\Support\CompanyDirectory;
use App\Support\Screen;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $counts = [];

        if ($user->hasRole('admin', 'sales')) {
            $counts['inquiries'] = Inquiry::visibleTo($user)->where('status', 'new')->count().' yêu cầu mới';
        }
        if ($user->hasRole('admin', 'editor')) {
            $counts['products'] = Product::where('status', 'draft')->count().' sản phẩm nháp';
        }

        return Screen::render('staff.dashboard', [
            'counts' => $counts,
            'directoryVisibility' => $user->hasRole('admin') ? [
                CompanyDirectory::Members->value => CompanyDirectory::Members->hasPublicEntries(),
                CompanyDirectory::Partners->value => CompanyDirectory::Partners->hasPublicEntries(),
            ] : [],
        ]);
    }
}
