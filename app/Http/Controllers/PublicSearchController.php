<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Support\Screen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Pdo\Sqlite;

class PublicSearchController extends Controller
{
    private const CONTENT = [
        'product' => ['model' => Product::class, 'column' => 'name', 'label' => 'Sản phẩm', 'route' => 'catalogue.show'],
        'project' => ['model' => Project::class, 'column' => 'title', 'label' => 'Dự án', 'route' => 'website.projects.show'],
        'post' => ['model' => Post::class, 'column' => 'title', 'label' => 'Tin tức', 'route' => 'website.posts.show'],
    ];

    public function __invoke(Request $request): View
    {
        $query = $request->query('q');
        $term = is_string($query) ? Str::substr(Str::squish($query), 0, 120) : '';

        if ($term === '') {
            return Screen::render('website.search', ['searchTerm' => $term, 'results' => null]);
        }

        $connection = DB::connection();
        $lower = 'LOWER';
        if ($connection->getDriverName() === 'sqlite') {
            // SQLite's built-in LOWER only case-folds ASCII, including on the local preview.
            $lower = 'bani_search_lower';
            $pdo = $connection->getReadPdo();
            $fold = static fn (?string $value): string => Str::lower($value ?? '');
            if ($pdo instanceof Sqlite) {
                $pdo->createFunction($lower, $fold, 1);
            } else {
                $pdo->sqliteCreateFunction($lower, $fold, 1);
            }
        }

        $pattern = '%'.strtr(Str::lower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $sources = [];
        foreach (self::CONTENT as $kind => $content) {
            $column = $content['column'];
            $sources[] = $content['model']::published()
                ->when($kind === 'post', fn ($source) => $source->ofKind(Post::NEWS))
                ->where(fn ($source) => $source
                    ->whereRaw("{$lower}({$column}) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("{$lower}(summary) LIKE ? ESCAPE '!'", [$pattern]))
                ->select([$column.' as title', 'summary', 'slug', 'published_at', 'id'])
                ->selectRaw('? as kind', [$kind])->toBase();
        }

        $matches = array_shift($sources);
        foreach ($sources as $source) {
            $matches->unionAll($source);
        }

        $results = $connection->query()->fromSub($matches, 'matches')
            ->orderByRaw("CASE WHEN {$lower}(title) LIKE ? ESCAPE '!' THEN 0 ELSE 1 END", [$pattern])
            ->latest('published_at')->orderBy('kind')->orderByDesc('id')->paginate(12)->appends(['q' => $term])
            ->through(fn (object $item) => [
                'title' => $item->title,
                'summary' => $item->summary,
                'label' => self::CONTENT[$item->kind]['label'],
                'url' => route(self::CONTENT[$item->kind]['route'], $item->slug),
            ]);

        return Screen::render('website.search', ['searchTerm' => $term, 'results' => $results]);
    }
}
