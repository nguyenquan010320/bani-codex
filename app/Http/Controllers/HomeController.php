<?php

namespace App\Http\Controllers;

use App\Models\BusinessArea;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Support\CataloguePresenter;
use App\Support\Screen;
use App\Support\WebsitePresenter;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(CataloguePresenter $catalogue, WebsitePresenter $website): View
    {
        $products = Product::published()->with('coverFile')->orderByRaw('cover_file_id IS NULL')
            ->latest('published_at')->latest('id')->limit(3)->get()
            ->map(fn (Product $product) => $catalogue->card($product) + [
                'quoteUrl' => route('inquiries.quote', ['product_id' => $product->id]),
            ]);
        $areas = BusinessArea::published()->orderBy('sort_order')->orderBy('id')->get()
            ->keyBy('slug')->map(fn (BusinessArea $area) => $website->area($area));

        return Screen::render('home', [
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
