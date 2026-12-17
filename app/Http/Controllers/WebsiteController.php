<?php

namespace App\Http\Controllers;

use App\Models\BusinessArea;
use App\Models\MemberCompany;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Support\PublicReview;
use App\Support\Screen;
use App\Support\SiteMedia;
use App\Support\WebsitePresenter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebsiteController extends Controller
{
    public function __construct(private WebsitePresenter $presenter) {}

    public function about(): View
    {
        $page = Page::published()->where('slug', Page::ABOUT_SLUG)->first();
        $article = $page ? $this->presenter->article($page) : [
            'title' => 'Giới thiệu Bani Group',
            'bodyHtml' => '<p>'.e(config('bani.company_intro')).'</p>',
        ];

        return Screen::render('website.about', [
            'article' => $article,
            'activeNav' => 'about',
        ]);
    }

    public function areas(): View
    {
        $items = BusinessArea::published()->withCoverProject()->orderBy('sort_order')->orderBy('id')
            ->get()->keyBy('slug')->map(fn (BusinessArea $area) => $this->presenter->areaCard($area));

        return Screen::render('website.areas', [
            'areaCount' => $items->count(),
            'primaryArea' => $items->pull('be-tong-khi-chung-ap'),
            'areas' => $items,
            'activeNav' => 'areas',
        ]);
    }

    public function area(string $slug): View
    {
        $area = BusinessArea::published()->withCoverProject()->where('slug', $slug)->firstOrFail();
        $projects = $area->projects()->published()->with('images')->latest('published_at')->latest('projects.id')->limit(3)->get();

        return $this->article('Lĩnh vực hoạt động', $this->presenter->article($area), [
            'activeNav' => 'areas',
            'backUrl' => route('website.areas'),
            'cards' => $projects->map(fn (Project $project) => $this->presenter->project($project)),
            'cardsTitle' => 'Dự án trong lĩnh vực',
            'links' => $slug === 'be-tong-khi-chung-ap'
                ? [['url' => route('catalogue.index'), 'label' => 'Xem sản phẩm bê tông khí chưng áp']]
                : [],
        ]);
    }

    public function projects(Request $request): View
    {
        $areas = BusinessArea::published()->orderBy('sort_order')->orderBy('id')->get();
        $slug = $request->query('linh_vuc');
        $active = is_string($slug) ? $areas->firstWhere('slug', $slug) : null;
        abort_if($slug !== null && $active === null, 404);
        $items = Project::published()->with(['images', 'areas' => fn ($areas) => $areas->published()->orderBy('sort_order')])
            ->when($active, fn ($query) => $query->whereHas('areas', fn ($areas) => $areas->whereKey($active->id)))
            ->latest('published_at')->latest('id')->paginate(12)->appends(['linh_vuc' => $active?->slug])
            ->through(fn (Project $project) => $this->presenter->project($project) + [
                'label' => $project->areas->pluck('name')->join(' · '),
                'scope' => $project->bani_scope,
            ]);

        return $this->listing('Dự án theo từng lĩnh vực', $items, 'Chưa có dự án được công bố trong danh sách này.', 'projects', [
            'areas' => $areas,
            'activeArea' => $active?->slug,
        ]);
    }

    public function project(string $slug): View
    {
        $project = Project::published()->with(['images', 'products' => fn ($products) => $products->published(),
            'areas' => fn ($areas) => $areas->published()->orderBy('sort_order')])
            ->where('slug', $slug)->first();
        $article = $project ? $this->presenter->article($project) : PublicReview::cards('projects')->firstWhere('slug', $slug);
        abort_unless($article, 404);

        return $this->article('Dự án', $article, [
            'activeNav' => 'projects',
            'backUrl' => route('website.projects'),
            'cardsTitle' => 'Sản phẩm đã cung cấp',
            'cards' => $project?->products->map(fn ($product) => [
                'title' => $product->name, 'summary' => $product->summary, 'url' => route('catalogue.show', $product->slug),
            ]),
        ]);
    }

    public function posts(): View
    {
        $items = Post::ofKind(Post::NEWS)->published()->with('coverFile')->latest('published_at')->latest('id')->paginate(12)
            ->through(fn (Post $post) => $this->presenter->post($post));
        $cards = $items->total() === 0 && $items->onFirstPage()
            ? PublicReview::cards('posts')
            : collect($items->items());
        $primaryPost = $items->onFirstPage() ? $cards->first() : null;
        $posts = $primaryPost ? $cards->slice(1)->values() : $cards->values();

        return Screen::render('website.posts', [
            'title' => 'Tin tức & Tài liệu kỹ thuật',
            'postCount' => $items->total() ?: $cards->count(),
            'primaryPost' => $primaryPost,
            'posts' => $posts,
            'items' => $items,
            'empty' => 'Chưa có bài viết được công bố.',
            'activeNav' => 'posts',
        ]);
    }

    public function post(string $slug): View
    {
        $post = Post::ofKind(Post::NEWS)->published()->with('coverFile')->where('slug', $slug)->first();
        $article = $post ? $this->presenter->article($post) : PublicReview::cards('posts')->firstWhere('slug', $slug);
        $position = $article ? null : PublicReview::cards('recruitment')->firstWhere('slug', $slug);
        abort_unless($article || $position, 404);

        return $this->article($position ? 'Tuyển dụng' : 'Tin tức', $article ?? $position, [
            'activeNav' => 'posts', 'backUrl' => route('website.posts'),
        ]);
    }

    public function recruitment(): View
    {
        $items = Post::ofKind(Post::RECRUITMENT)->published()->with('coverFile')->latest('published_at')->latest('id')->paginate(12)
            ->through(fn (Post $post) => $this->presenter->post($post));

        return $this->listing('Tuyển dụng', $items, 'Hiện chưa có vị trí tuyển dụng được công bố.', 'recruitment');
    }

    public function position(string $slug): View
    {
        $post = Post::ofKind(Post::RECRUITMENT)->published()->with('coverFile')->where('slug', $slug)->firstOrFail();

        return $this->article('Tuyển dụng', $this->presenter->article($post), ['backUrl' => route('website.recruitment')]);
    }

    public function positionImage(string $slug): StreamedResponse
    {
        return SiteMedia::image(Post::ofKind(Post::RECRUITMENT)->published()->where('slug', $slug)->firstOrFail()->coverFile);
    }

    public function positionArticleImage(string $slug, int $file): StreamedResponse
    {
        $post = Post::ofKind(Post::RECRUITMENT)->published()->where('slug', $slug)->firstOrFail();

        return SiteMedia::image($post->articleImages()->whereKey($file)->first());
    }

    public function aboutArticleImage(int $file): StreamedResponse
    {
        $page = Page::published()->where('slug', Page::ABOUT_SLUG)->firstOrFail();

        return SiteMedia::image($page->articleImages()->whereKey($file)->first());
    }

    public function areaArticleImage(string $slug, int $file): StreamedResponse
    {
        $area = BusinessArea::published()->where('slug', $slug)->firstOrFail();

        return SiteMedia::image($area->articleImages()->whereKey($file)->first());
    }

    public function areaImage(string $slug): StreamedResponse
    {
        return SiteMedia::image(BusinessArea::published()->where('slug', $slug)->firstOrFail()->coverFile);
    }

    public function projectImage(string $slug, int $file): StreamedResponse
    {
        $project = Project::published()->where('slug', $slug)->firstOrFail();

        return SiteMedia::image(
            $project->images()->whereKey($file)->first()
            ?? $project->articleImages()->whereKey($file)->first()
        );
    }

    public function postImage(string $slug): StreamedResponse
    {
        return SiteMedia::image(Post::ofKind(Post::NEWS)->published()->where('slug', $slug)->firstOrFail()->coverFile);
    }

    public function postArticleImage(string $slug, int $file): StreamedResponse
    {
        $post = Post::ofKind(Post::NEWS)->published()->where('slug', $slug)->firstOrFail();

        return SiteMedia::image($post->articleImages()->whereKey($file)->first());
    }

    public function logo(int $file): StreamedResponse
    {
        return SiteMedia::image(SiteSetting::whereKey(1)->where('logo_file_id', $file)->firstOrFail()->logoFile);
    }

    public function memberLogo(MemberCompany $member, int $file): StreamedResponse
    {
        abort_unless($member->is_visible && $member->logo_file_id === $file, 404);

        return SiteMedia::image($member->logoFile);
    }

    private function listing(string $title, LengthAwarePaginator $items, string $empty, string $activeNav, array $extra = []): View
    {
        $cards = $items->total() === 0 && $items->onFirstPage()
            ? PublicReview::cards($activeNav)->when($extra['activeArea'] ?? null, fn ($cards, $slug) => $cards->where('area_slug', $slug))
            : $items;

        return Screen::render('website.index', compact('title', 'items', 'empty', 'activeNav', 'cards') + $extra);
    }

    private function article(string $section, array $article, array $extra = []): View
    {
        return Screen::render('website.article', compact('section', 'article') + $extra);
    }
}
