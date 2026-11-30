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
    public function index(): View
    {
        $categories = ProductCategory::query()->orderBy('sort_order')->orderBy('id')->paginate(20);

        return Screen::render('staff.categories.index', [
            'categories' => $categories,
            'createUrl' => route('staff.categories.store'),
            'updateUrls' => $categories->getCollection()->mapWithKeys(
                fn (ProductCategory $category) => [$category->id => route('staff.categories.update', $category)]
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
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'description' => ['nullable', 'string', 'max:12000'],
            'sort_order' => ['required', 'integer', 'between:0,2147483647'],
            'is_active' => ['required', 'boolean'],
        ]);

        try {
            DB::transaction(function () use ($fields, $category): void {
                $current = $category ? ProductCategory::query()->lockForUpdate()->findOrFail($category->id) : new ProductCategory;
                $current->fill($fields)->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'Đường dẫn nhóm đã được sử dụng.']);
        }

        return redirect()->route('staff.categories.index', status: 303)->with('status', 'Đã lưu nhóm sản phẩm.');
    }
}
