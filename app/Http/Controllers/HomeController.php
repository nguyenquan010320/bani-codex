<?php

namespace App\Http\Controllers;

use App\Models\BusinessArea;
use App\Models\HomePageSetting;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Support\CataloguePresenter;
use App\Support\CompanyDirectory;
use App\Support\HomeBanner;
use App\Support\HomeBenefits;
use App\Support\HomeFeaturedSection;
use App\Support\HomeTestimonials;
use App\Support\PublicNavigation;
use App\Support\PublicReview;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\SiteProfile;
use App\Support\WebsiteCopy;
use App\Support\WebsitePresenter;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HomeController extends Controller
{
    public function __invoke(CataloguePresenter $catalogue, WebsitePresenter $website, SiteProfile $profile): View
    {
        $review = PublicReview::enabled();
        $homeSettings = HomePageSetting::current();
        $aboutBody = Page::published()->where('slug', Page::ABOUT_SLUG)->value('body');
        $aboutSummary = $website->aboutSummary($aboutBody ?? '');
        $brand = $profile->brand();
        $memberCompanies = CompanyDirectory::Members->publicCards();
        $memberCompaniesAreIllustrative = $review && $memberCompanies === [];
        $partners = CompanyDirectory::Partners->publicCards();
        $partnersAreIllustrative = $review && $partners === [];
        $products = HomeFeaturedSection::Products->homepageQuery($homeSettings)->with('coverFile')
            ->when($review, fn ($query) => $query->orderByRaw('CASE slug WHEN ? THEN 1 WHEN ? THEN 2 ELSE 0 END', [
                'minh-hoa-tam-be-tong-khi', 'minh-hoa-gach-aac',
            ]))
            ->orderByRaw('cover_file_id IS NULL')->latest('published_at')->latest('id')
            ->limit(HomeFeaturedSection::LIMIT)->get()
            ->map(function (Product $product) use ($catalogue, $review): array {
                $card = $catalogue->card($product);
                $sampleImage = $review && ! $card['cover'] ? config('bani-home-preview.product_images.'.$product->slug) : null;
                if ($sampleImage) {
                    $card['cover'] = ['url' => asset($sampleImage), 'alt' => 'Ảnh minh họa '.$product->name];
                }

                return $card;
            });

        $areaLinks = PublicNavigation::areaLinks();
        $areas = BusinessArea::published()->whereIn('slug', array_column($areaLinks, 'slug'))
            ->withCoverProject(withImages: false)->get()->keyBy('slug');
        $featuredProjects = HomeFeaturedSection::Projects->homepageQuery($homeSettings)
            ->latest('published_at')->latest('id')->limit(HomeFeaturedSection::PROJECT_LIMIT)->get();
        // A featured project may also provide a business area's image. Hydrate both instances in one query.
        $featuredProjects->concat($areas->flatMap(fn (BusinessArea $area) => $area->projects))->load('images');

        $areaCards = collect($areaLinks)->filter(fn (array $link) => $areas->has($link['slug']))
            ->mapWithKeys(fn (array $link) => [
                $link['slug'] => ['label' => $link['label']] + $website->areaCard($areas->get($link['slug'])),
            ]);
        $projects = $featuredProjects->map(fn (Project $project) => $website->project($project));
        $posts = HomeFeaturedSection::Posts->homepageQuery($homeSettings)->with('coverFile')
            ->latest('published_at')->latest('id')->limit(HomeFeaturedSection::POST_LIMIT)->get()
            ->map(fn (Post $post) => $website->post($post));
        $homeExamples = PublicReview::homeExamplesEnabled();
        $testimonials = HomeTestimonials::publicCards();
        $testimonialsAreIllustrative = $homeExamples && $testimonials === [];
        $positions = Post::ofKind(Post::RECRUITMENT)->published()->with('coverFile')
            ->latest('published_at')->latest('id')->limit(3)->get()
            ->map(fn (Post $post) => $website->post($post))->all();
        $recruitment = $positions ?: config('bani.recruitment', []);
        $recruitmentIsIllustrative = $homeExamples && $recruitment === [];

        return Screen::render('home', [
            'homeSettings' => $homeSettings,
            'copy' => array_merge(...array_values(WebsiteCopy::home($brand['name'], $homeSettings))),
            'heroSlides' => HomeBanner::slides($homeSettings),
            'aboutImageUrl' => $homeSettings?->about_mode === 'image' && $homeSettings->about_image_id
                ? route('home.image', ['block' => 'about', 'file' => $homeSettings->about_image_id]) : null,
            'aboutVideoId' => $homeSettings?->about_mode === 'youtube' ? $homeSettings->about_video_id : null,
            'aboutSummary' => $aboutSummary,
            'contactInfo' => $profile->contact(),
            'memberCompanies' => $memberCompaniesAreIllustrative ? config('bani-home-preview.member_companies', []) : $memberCompanies,
            'memberCompaniesAreIllustrative' => $memberCompaniesAreIllustrative,
            'partners' => $partnersAreIllustrative ? config('bani-home-preview.partners', []) : $partners,
            'partnersAreIllustrative' => $partnersAreIllustrative,
            'products' => $products,
            'areas' => $areaCards,
            'defaultMenuAreaLinks' => $areaLinks,
            'projects' => $projects,
            'benefits' => HomeBenefits::cards($brand),
            'testimonials' => $testimonialsAreIllustrative ? config('bani-home-preview.testimonials', []) : $testimonials,
            'testimonialsAreIllustrative' => $testimonialsAreIllustrative,
            'recruitment' => $recruitmentIsIllustrative ? PublicReview::cards('recruitment')->all() : $recruitment,
            'recruitmentIsIllustrative' => $recruitmentIsIllustrative,
            'hasRecruitmentPosts' => $positions !== [],
            'posts' => $posts->isNotEmpty() ? $posts : PublicReview::cards('posts'),
        ]);
    }

    public function image(string $block, int $file): StreamedResponse
    {
        $settings = HomePageSetting::current();
        $image = match (true) {
            $block === 'banner' => HomeBanner::image($settings, $file),
            $block === 'benefit' => HomeBenefits::image($file),
            $block === 'testimonial' => HomeTestimonials::image($file),
            $block === 'about' && $settings?->about_mode === 'image' => $settings->aboutImage,
            default => null,
        };
        abort_unless($image?->id === $file, 404);

        return SiteMedia::image($image);
    }
}
