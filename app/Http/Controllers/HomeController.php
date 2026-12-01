<?php

namespace App\Http\Controllers;

use App\Models\BusinessArea;
use App\Models\MemberCompany;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Support\CataloguePresenter;
use App\Support\Screen;
use App\Support\WebsitePresenter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, CataloguePresenter $catalogue, WebsitePresenter $website): View
    {
        $stitchPreview = app()->isLocal() && $request->boolean('stitch-preview');
        $footerPreview = app()->isLocal() && $request->boolean('footer-preview');
        $members = $footerPreview ? [] : MemberCompany::visible()->orderBy('id')->get()
            ->map(fn (MemberCompany $member) => [
                'name' => $member->name,
                'url' => $member->website_url,
                'logo' => $member->logo_file_id
                    ? route('website.members.logo', ['member' => $member, 'file' => $member->logo_file_id])
                    : null,
            ])->all();
        $membersAreIllustrative = $footerPreview || ($stitchPreview && $members === []);
        $products = Product::published()->with('coverFile')
            ->when($stitchPreview, fn ($query) => $query->orderByRaw('CASE slug WHEN ? THEN 1 WHEN ? THEN 2 ELSE 0 END', [
                'minh-hoa-tam-be-tong-khi', 'minh-hoa-gach-aac',
            ]))
            ->orderByRaw('cover_file_id IS NULL')
            ->latest('published_at')->latest('id')->limit(3)->get()
            ->map(fn (Product $product) => $catalogue->card($product) + [
                'quoteUrl' => route('inquiries.quote', ['product_id' => $product->id]),
                'previewImage' => $stitchPreview ? match ($product->slug) {
                    'minh-hoa-tam-be-tong-khi' => 'illustrations/stitch-alc-panels.jpg',
                    'minh-hoa-gach-aac' => 'illustrations/stitch-aac-closeup.jpg',
                    default => null,
                } : null,
            ]);
        $areas = BusinessArea::published()->orderBy('sort_order')->orderBy('id')->get()
            ->keyBy('slug')->map(fn (BusinessArea $area) => $website->area($area));

        return Screen::render('home', [
            'stitchPreview' => $stitchPreview,
            'members' => $membersAreIllustrative ? config('bani-home-preview.members') : $members,
            'membersAreIllustrative' => $membersAreIllustrative,
            'products' => $products,
            'primaryArea' => $areas->pull('be-tong-khi-chung-ap'),
            'areas' => $areas,
            'projects' => Project::published()->with(['images', 'areas' => fn ($areas) => $areas->published()->orderBy('sort_order')])
                ->latest('published_at')->latest('id')->limit(3)->get()
                ->map(fn (Project $project) => $website->project($project) + [
                    'area' => $project->areas->first()?->name,
                    'scope' => $project->bani_scope,
                ]),
            'posts' => Post::published()->with('coverFile')->latest('published_at')->latest('id')->limit(3)->get()
                ->map(fn (Post $post) => $website->post($post)),
        ]);
    }
}
