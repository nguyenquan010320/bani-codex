<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use App\Support\Screen;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ProductCategory::query()->withCount(['products as published_product_count' =>
            fn ($products) => $products->where('status', 'published'),
        ])->orderBy('sort_order')->orderBy('id')->paginate(20);

        if ($request->session()->has('categoryHideConfirmation') && $request->session()->hasOldInput('_categoryForm')) {
            $request->session()->keep('categoryHideConfirmation');
        }

        return Screen::render('staff.categories.index', [
            'categories' => $categories,
            'createUrl' => route('staff.categories.store'),
            'updateUrls' => $categories->getCollection()->mapWithKeys(
                fn (ProductCategory $category) => [$category->id => route('staff.categories.update', [
                    'category' => $category, 'page' => $categories->currentPage() > 1 ? $categories->currentPage() : null,
                ])]
            )->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function update(Request $request, ProductCategory $category): RedirectResponse
    {
        return $this->save($request, $category);
    }

    private function save(Request $request, ?ProductCategory $category = null): RedirectResponse
    {
        $page = $request->integer('page', 1);
        $response = redirect()->route('staff.categories.index', $page > 1 ? ['page' => $page] : [], 303);
        if ($category && $request->boolean('cancel_hide')) {
            $request->session()->forget('categoryHideConfirmation');

            return $response->withFragment('nhom-'.$category->id);
        }

        $fields = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'description' => ['nullable', 'string', 'max:12000'],
            'sort_order' => ['required', 'integer', 'between:0,2147483647'],
            'is_active' => ['required', 'boolean'],
            'confirmed_product_count' => ['sometimes', 'integer', 'min:1'],
        ]);
        $confirmedCount = (int) ($fields['confirmed_product_count'] ?? 0);
        unset($fields['confirmed_product_count']);
        $confirmation = $request->session()->get('categoryHideConfirmation');

        try {
            $affected = DB::transaction(function () use ($fields, $category, $confirmedCount, $confirmation): ?int {
                $current = $category ? ProductCategory::query()->lockForUpdate()->findOrFail($category->id) : new ProductCategory;
                if ($current->is_active && ! $fields['is_active']) {
                    $count = $current->products()->where('status', 'published')->count();
                    if ($count > 0 && ($confirmedCount !== $count || $confirmation !== ['id' => $current->id, 'count' => $count])) {
                        return $count;
                    }
                }
                $current->fill($fields)->save();

                return null;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Đường dẫn nhóm đã được sử dụng.']);
        }

        if ($affected !== null) {
            return $response->withFragment('nhom-'.$category->id)
                ->withInput($fields + ['_categoryForm' => $category->id])
                ->with('categoryHideConfirmation', ['id' => $category->id, 'count' => $affected]);
        }

        $request->session()->forget('categoryHideConfirmation');

        return $response->with('status', 'Đã lưu nhóm sản phẩm.');
    }
}
