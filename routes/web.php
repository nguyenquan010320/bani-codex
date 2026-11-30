<?php

use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\InquirySubmissionController;
use App\Http\Controllers\StaffCategoryController;
use App\Http\Controllers\StaffInquiryController;
use App\Http\Controllers\StaffProductController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Middleware\EnsureActiveStaff;
use App\Http\Middleware\RequireStaffRole;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('catalogue.index'));

Route::get('/san-pham', [CatalogueController::class, 'index'])->name('catalogue.index');
Route::get('/san-pham/nhom/{slug}', [CatalogueController::class, 'index'])->name('catalogue.category');
Route::get('/san-pham/{slug}', [CatalogueController::class, 'show'])->name('catalogue.show');
Route::get('/san-pham/{slug}/tep/{kind}', [CatalogueController::class, 'media'])
    ->whereIn('kind', ['cover', 'catalogue'])->name('catalogue.media');

Route::controller(InquirySubmissionController::class)->name('inquiries.')->group(function (): void {
    Route::get('/bao-gia', 'quote')->block(30, 10)->name('quote');
    Route::get('/lien-he', 'contact')->block(30, 10)->name('contact');
    Route::get('/yeu-cau/da-tiep-nhan/{receipt}', 'confirmation')->name('confirmation');

    Route::middleware('throttle:inquiries')->group(function (): void {
        Route::post('/bao-gia', 'storeQuote')->block(60, 10)->name('quote.store');
        Route::post('/lien-he', 'storeContact')->block(60, 10)->name('contact.store');
    });
});

Route::prefix('quan-tri')->name('staff.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/dang-nhap', [StaffSessionController::class, 'show'])->name('login');
        Route::post('/dang-nhap', [StaffSessionController::class, 'store'])->middleware('throttle:staff-login')->name('login.store');
    });

    Route::middleware(['auth', EnsureActiveStaff::class])->group(function (): void {
        Route::get('/', [StaffSessionController::class, 'home'])->name('home');
        Route::post('/dang-xuat', [StaffSessionController::class, 'destroy'])->name('logout');

        Route::controller(StaffInquiryController::class)->prefix('yeu-cau')->name('inquiries.')
            ->middleware(RequireStaffRole::class.':admin,sales')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{inquiry}', 'show')->whereNumber('inquiry')->name('show');

                foreach (['tu-nhan' => 'claim', 'phan-cong' => 'assign', 'hoan-tat' => 'complete', 'mo-lai' => 'reopen'] as $path => $action) {
                    Route::post('/{inquiry}/'.$path, 'change')->whereNumber('inquiry')
                        ->defaults('inquiryAction', $action)->name($action);
                }

                Route::post('/{inquiry}/ghi-chu', 'note')->whereNumber('inquiry')->name('note');
                Route::post('/{inquiry}/gui-lai-thong-bao', 'retry')->whereNumber('inquiry')->name('retryNotification');
            });

        Route::controller(StaffProductController::class)->prefix('san-pham')->name('products.')
            ->middleware(RequireStaffRole::class.':admin,editor')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/tao', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{product}/sua', 'edit')->whereNumber('product')->name('edit');
                Route::post('/{product}', 'update')->whereNumber('product')->name('update');
                Route::get('/{product}/xem-truoc', 'preview')->whereNumber('product')->name('preview');
                Route::get('/{product}/tep/{kind}', 'media')->whereNumber('product')->whereIn('kind', ['cover', 'catalogue'])->name('media');
                Route::post('/{product}/xuat-ban', 'publish')->whereNumber('product')->name('publish');
                Route::post('/{product}/an', 'hide')->whereNumber('product')->name('hide');
            });

        Route::controller(StaffCategoryController::class)->prefix('nhom-san-pham')->name('categories.')
            ->middleware(RequireStaffRole::class.':admin')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('/{category}', 'update')->whereNumber('category')->name('update');
            });
    });
});
