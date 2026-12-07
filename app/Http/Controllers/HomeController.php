<?php

namespace App\Http\Controllers;

use App\Models\BusinessArea;
use App\Models\HomePageSetting;
use App\Models\MemberCompany;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Support\CataloguePresenter;
use App\Support\HomeFeaturedSection;
use App\Support\PublicReview;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\SiteProfile;
use App\Support\WebsiteCopy;
use App\Support\WebsitePresenter;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HomeController extends Controller
{
    public function __invoke(CataloguePresenter $catalogue, WebsitePresenter $website, SiteProfile $profile): View
    {
        $review = PublicReview::enabled();
        $homeSettings = HomePageSetting::current();
        $aboutBody = Page::published()->where('slug', Page::ABOUT_SLUG)->value('body');
        $members = MemberCompany::visible()->orderBy('id')->get()
            ->sortBy(fn (MemberCompany $member) => $member->displayPosition())->values()
            ->map(fn (MemberCompany $member) => [
                'name' => $member->name,
                'url' => $member->website_url,
                'logo' => $member->logo_file_id
                    ? route('website.members.logo', ['member' => $member, 'file' => $member->logo_file_id])
                    : null,
            ])->all();
        $membersAreIllustrative = $review && $members === [];
        $productsQuery = HomeFeaturedSection::Products->published()->with('coverFile')
            ->when($review, fn ($query) => $query->orderByRaw('CASE slug WHEN ? THEN 1 WHEN ? THEN 2 ELSE 0 END', [
                'minh-hoa-tam-be-tong-khi', 'minh-hoa-gach-aac',
            ]))
            ->orderByRaw('cover_file_id IS NULL')
            ->latest('published_at')->latest('id');
        $automaticProducts = (clone $productsQuery)->limit(HomeFeaturedSection::LIMIT)->get();
        $automaticCards = $automaticProducts->mapWithKeys(fn (Product $product) => [$product->id => $catalogue->card($product)]);
        $bannerProduct = $automaticCards->first(fn (array $card) => $card['cover'] && ! $card['isDemo']);
        $products = HomeFeaturedSection::ordered($productsQuery, HomeFeaturedSection::Products->saved($homeSettings), $automaticProducts)
            ->map(function (Product $product) use ($catalogue, $automaticCards, $review): array {
                $card = $automaticCards->get($product->id) ?? $catalogue->card($product);
                $sampleImage = $review && ! $card['cover'] ? config('bani-home-preview.product_images.'.$product->slug) : null;
                if ($sampleImage) {
                    $card['cover'] = ['url' => asset($sampleImage), 'alt' => 'Ảnh minh họa '.$product->name];
                }

                return $card + [
                    'quoteUrl' => route('inquiries.quote', ['product_id' => $product->id]),
                ];
            });
        $areas = BusinessArea::published()->withCoverProject()->orderBy('sort_order')->orderBy('id')->get()
            ->keyBy('slug')->map(fn (BusinessArea $area) => $website->areaCard($area));
        $projects = $this->projectsByArea($website, HomeFeaturedSection::Projects->saved($homeSettings));
        $postsQuery = HomeFeaturedSection::Posts->published()->with('coverFile')->latest('published_at')->latest('id');
        $posts = HomeFeaturedSection::ordered($postsQuery, HomeFeaturedSection::Posts->saved($homeSettings))
            ->map(fn (Post $post) => $website->post($post));

        return Screen::render('home', [
            'homeSettings' => $homeSettings,
            'copy' => array_merge(...array_values(WebsiteCopy::home($profile->brand()['name'], $homeSettings))),
            'bannerImage' => $homeSettings?->banner_image_id ? [
                'url' => route('home.image', ['block' => 'banner', 'file' => $homeSettings->banner_image_id]),
                'alt' => $homeSettings->banner_image_alt ?? $homeSettings->banner_title ?? HomePageSetting::BANNER_TITLE,
            ] : null,
            'aboutImageUrl' => $homeSettings?->about_mode === 'image' && $homeSettings->about_image_id
                ? route('home.image', ['block' => 'about', 'file' => $homeSettings->about_image_id]) : null,
            'aboutVideoId' => $homeSettings?->about_mode === 'youtube' ? $homeSettings->about_video_id : null,
            'defaultBannerCover' => $bannerProduct['cover'] ?? null,
            'aboutSummary' => $website->aboutSummary($aboutBody ?? ''),
            'contactInfo' => $profile->contact(),
            'sampleHeroImage' => $review ? asset(config('bani-home-preview.hero_image')) : null,
            'members' => $membersAreIllustrative ? config('bani-home-preview.members') : $members,
            'membersAreIllustrative' => $membersAreIllustrative,
            'products' => $products,
            'primaryArea' => $areas->pull('be-tong-khi-chung-ap'),
            'areas' => $areas,
            'projects' => $projects,
            'posts' => $posts->isNotEmpty() ? $posts : PublicReview::cards('posts'),
        ]);
    }

    private function projectsByArea(WebsitePresenter $website, array $featured): Collection
    {
        return BusinessArea::published()->orderBy('sort_order')->orderBy('id')
            ->with(['projects' => function ($projects) use ($featured): void {
                $projects->published()->with('images');
                if ($featured !== []) {
                    $when = implode(' ', array_map(fn ($rank) => "WHEN ? THEN $rank", array_keys($featured)));
                    $projects->orderByRaw('CASE projects.id '.$when.' ELSE '.count($featured).' END', $featured);
                }
                $projects->latest('projects.published_at')->latest('projects.id')->limit(1);
            }])->get()
            ->filter(fn (BusinessArea $area) => $area->projects->isNotEmpty())
            ->map(function (BusinessArea $area) use ($website): array {
                $project = $area->projects->first();

                return array_replace($website->project($project), [
                    'area' => $area->name,
                    'scope' => $project->bani_scope,
                    'url' => route('website.projects', ['linh_vuc' => $area->slug]),
                ]);
            })->values();
    }

    public function image(string $block, int $file): StreamedResponse
    {
        $settings = HomePageSetting::current();
        $image = match (true) {
            $block === 'banner' => $settings?->bannerImage,
            $settings?->about_mode === 'image' => $settings->aboutImage,
            default => null,
        };
        abort_unless($image?->id === $file, 404);

        return SiteMedia::image($image);
    }
}
