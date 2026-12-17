<?php

use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquirySubmissionController;
use App\Http\Controllers\PublicSearchController;
use App\Http\Controllers\StaffCategoryController;
use App\Http\Controllers\StaffContentController;
use App\Http\Controllers\StaffDashboardController;
use App\Http\Controllers\StaffHomePageController;
use App\Http\Controllers\StaffInquiryController;
use App\Http\Controllers\StaffImageLibraryController;
use App\Http\Controllers\StaffMemberCompanyController;
use App\Http\Controllers\StaffMenuController;
use App\Http\Controllers\StaffProductController;
use App\Http\Controllers\StaffSessionController;
use App\Http\Controllers\StaffSettingsController;
use App\Http\Controllers\StaffUserController;
use App\Http\Controllers\WebsiteController;
use App\Http\Middleware\EnsureActiveStaff;
use App\Http\Middleware\RequireStaffRole;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/tim-kiem', PublicSearchController::class)->name('website.search');
Route::get('/trang-chu/anh/{block}/{file}', [HomeController::class, 'image'])
    ->whereIn('block', ['banner', 'about', 'benefit', 'testimonial'])->whereNumber('file')->name('home.image');

Route::controller(WebsiteController::class)->name('website.')->group(function (): void {
    Route::get('/gioi-thieu', 'about')->name('about');
    Route::get('/gioi-thieu/anh-noi-dung/{file}', 'aboutArticleImage')->whereNumber('file')->name('about.article-media');
    Route::get('/linh-vuc', 'areas')->name('areas');
    Route::get('/linh-vuc/{slug}', 'area')->name('areas.show');
    Route::get('/linh-vuc/{slug}/anh', 'areaImage')->name('areas.media');
    Route::get('/linh-vuc/{slug}/anh-noi-dung/{file}', 'areaArticleImage')->whereNumber('file')->name('areas.article-media');
    Route::get('/du-an', 'projects')->name('projects');
    Route::get('/du-an/{slug}', 'project')->name('projects.show');
    Route::get('/du-an/{slug}/anh/{file}', 'projectImage')->whereNumber('file')->name('projects.media');
    Route::get('/tin-tuc', 'posts')->name('posts');
    Route::get('/tin-tuc/{slug}', 'post')->name('posts.show');
    Route::get('/tin-tuc/{slug}/anh', 'postImage')->name('posts.media');
    Route::get('/tin-tuc/{slug}/anh-noi-dung/{file}', 'postArticleImage')->whereNumber('file')->name('posts.article-media');
    Route::get('/tuyen-dung', 'recruitment')->name('recruitment');
    Route::get('/tuyen-dung/{slug}', 'position')->name('recruitment.show');
    Route::get('/tuyen-dung/{slug}/anh', 'positionImage')->name('recruitment.media');
    Route::get('/tuyen-dung/{slug}/anh-noi-dung/{file}', 'positionArticleImage')->whereNumber('file')->name('recruitment.article-media');
    Route::get('/thuong-hieu/logo/{file}', 'logo')->whereNumber('file')->name('logo');
    Route::get('/cong-ty-thanh-vien/{member}/logo/{file}', 'memberLogo')->whereNumber(['member', 'file'])->name('members.logo');
});

Route::get('/san-pham', [CatalogueController::class, 'index'])->name('catalogue.index');
Route::get('/san-pham/nhom/{slug}', [CatalogueController::class, 'index'])->name('catalogue.category');
Route::get('/san-pham/{slug}', [CatalogueController::class, 'show'])->name('catalogue.show');
Route::get('/san-pham/{slug}/anh-noi-dung/{file}', [CatalogueController::class, 'articleImage'])->whereNumber('file')->name('catalogue.article-media');
Route::get('/san-pham/{slug}/bo-anh/{file}', [CatalogueController::class, 'galleryImage'])->whereNumber('file')->name('catalogue.gallery-media');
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

Route::get('/admin', fn () => redirect()->route('staff.home'))
    ->middleware(['auth', EnsureActiveStaff::class]);

Route::prefix('quan-tri')->name('staff.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/dang-nhap', [StaffSessionController::class, 'show'])->name('login');
        Route::post('/dang-nhap', [StaffSessionController::class, 'store'])->middleware('throttle:staff-login')->name('login.store');
    });

    Route::middleware(['auth', EnsureActiveStaff::class])->group(function (): void {
        Route::get('/', StaffDashboardController::class)->name('home');
        Route::controller(StaffHomePageController::class)->prefix('trang-chu')->name('website.home')
            ->middleware(RequireStaffRole::class.':admin,editor')->group(function (): void {
                Route::get('/', 'edit');
                Route::post('/banner', 'banner')->name('.banner');
                Route::post('/ve-chung-toi', 'about')->name('.about');
                Route::post('/loi-ich', 'benefits')->name('.benefits');
                Route::post('/khach-hang/phan-hoi/{testimonial?}', 'testimonial')->whereNumber('testimonial')->name('.testimonial');
                Route::post('/khach-hang/phan-hoi/{testimonial}/hien-thi', 'testimonialVisibility')->whereNumber('testimonial')->name('.testimonial.visibility');
                Route::post('/khach-hang/phan-hoi/{testimonial}/thu-tu', 'testimonialReorder')->whereNumber('testimonial')->name('.testimonial.reorder');
                Route::post('/noi-bat/{section}', 'featured')->name('.featured');
                Route::post('/noi-dung/{block}', 'copy')
                    ->whereIn('block', ['san-pham', 'linh-vuc', 'du-an', 'tin-tuc', 'lien-he', 'cong-ty-thanh-vien', 'khach-hang'])->name('.copy');
                Route::get('/anh/{block}/{file}', 'image')->whereIn('block', ['banner', 'about', 'benefit', 'testimonial'])
                    ->whereNumber('file')->name('.image');
            });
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

        Route::controller(StaffImageLibraryController::class)->prefix('thu-vien-anh')->name('image-library.')
            ->middleware(RequireStaffRole::class.':admin,editor')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/danh-sach', 'items')->name('items');
                Route::post('/tai-len', 'upload')->name('upload');
                Route::get('/anh/{file}', 'image')->whereNumber('file')->name('image');
                Route::get('/anh/{file}/xem-nhanh', 'thumbnail')->whereNumber('file')->name('thumbnail');
                Route::post('/anh/{file}/xoa', 'destroy')->whereNumber('file')->name('destroy');
            });

        Route::controller(StaffProductController::class)->prefix('san-pham')->name('products.')
            ->middleware(RequireStaffRole::class.':admin,editor')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/tao', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{product}/sua', 'edit')->whereNumber('product')->name('edit');
                Route::post('/{product}', 'update')->whereNumber('product')->name('update');
                Route::get('/{product}/xem-truoc', 'preview')->whereNumber('product')->name('preview');
                Route::get('/{product}/anh-noi-dung/{file}', 'articleImage')->whereNumber(['product', 'file'])->name('article-media');
                Route::get('/{product}/bo-anh/{file}', 'galleryImage')->whereNumber(['product', 'file'])->name('gallery-media');
                Route::get('/{product}/tep/{kind}', 'media')->whereNumber('product')->whereIn('kind', ['cover', 'catalogue'])->name('media');
                Route::post('/{product}/xuat-ban', 'publish')->whereNumber('product')->name('publish');
                Route::post('/{product}/an', 'hide')->whereNumber('product')->name('hide');
                Route::delete('/{product}', 'destroy')->whereNumber('product')->name('destroy');
            });

        foreach (['linh-vuc' => 'areas', 'du-an' => 'projects', 'tin-tuc' => 'posts', 'tuyen-dung' => 'recruitment', 'trang-noi-dung' => 'pages'] as $path => $section) {
            Route::controller(StaffContentController::class)->prefix($path)->name('content.'.$section.'.')
                ->middleware(RequireStaffRole::class.':admin,editor')->group(function () use ($section): void {
                    Route::get('/', 'index')->defaults('contentKey', $section)->name('index');
                    Route::get('/tao', 'create')->defaults('contentKey', $section)->name('create');
                    Route::post('/', 'store')->defaults('contentKey', $section)->name('store');
                    Route::get('/{id}/sua', 'edit')->whereNumber('id')->defaults('contentKey', $section)->name('edit');
                    Route::post('/{id}', 'update')->whereNumber('id')->defaults('contentKey', $section)->name('update');
                    Route::get('/{id}/xem-truoc', 'preview')->whereNumber('id')->defaults('contentKey', $section)->name('preview');
                    Route::get('/{id}/anh/{file}', 'media')->whereNumber(['id', 'file'])->defaults('contentKey', $section)->name('media');
                    Route::post('/{id}/xuat-ban', 'publish')->whereNumber('id')->defaults('contentKey', $section)->name('publish');
                    Route::post('/{id}/an', 'hide')->whereNumber('id')->defaults('contentKey', $section)->name('hide');
                    if ($section === 'areas') {
                        Route::delete('/{id}', 'destroyArea')->whereNumber('id')->name('destroy');
                    } elseif ($section === 'posts') {
                        Route::delete('/{id}', 'destroyPost')->whereNumber('id')->name('destroy');
                    }
                });
        }

        Route::middleware(RequireStaffRole::class.':admin')->group(function (): void {
            Route::controller(StaffMenuController::class)->prefix('menu')->name('menu.')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/tao/{group?}', 'create')->name('create');
                Route::post('/tao/{group}', 'store')->name('store');
                Route::get('/{group}/{item}/sua', 'edit')->name('edit');
                Route::post('/{group}/{item}', 'update')->name('update');
                Route::post('/{group}/{item}/hien-thi', 'visibility')->name('visibility');
                Route::post('/{group}/{item}/thu-tu', 'reorder')->name('reorder');
            });
            Route::get('/cau-hinh', [StaffSettingsController::class, 'edit'])->name('settings.edit');
            Route::post('/cau-hinh', [StaffSettingsController::class, 'update'])->name('settings.update');
            Route::get('/doi-tac-chien-luoc', [StaffMemberCompanyController::class, 'index'])->name('members.list');
            foreach (['cong-ty-thanh-vien' => 'members', 'thanh-vien' => 'companies'] as $path => $name) {
                Route::controller(StaffMemberCompanyController::class)->prefix($path)->name($name.'.')->group(function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::get('/tao', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{member}/sua', 'edit')->whereNumber('member')->name('edit');
                    Route::post('/{member}', 'update')->whereNumber('member')->name('update');
                    Route::post('/{member}/hien-thi', 'visibility')->whereNumber('member')->name('visibility');
                    Route::post('/{member}/thu-tu', 'reorder')->whereNumber('member')->name('reorder');
                    Route::get('/{member}/logo/{file}', 'logo')->whereNumber(['member', 'file'])->name('logo');
                });
            }
            Route::controller(StaffUserController::class)->prefix('nguoi-dung')->name('users.')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/tao', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{account}/sua', 'edit')->whereNumber('account')->name('edit');
                Route::post('/{account}', 'update')->whereNumber('account')->name('update');
            });
        });

        Route::controller(StaffCategoryController::class)->prefix('nhom-san-pham')->name('categories.')
            ->middleware(RequireStaffRole::class.':admin')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('/{category}', 'update')->whereNumber('category')->name('update');
            });
    });
});
