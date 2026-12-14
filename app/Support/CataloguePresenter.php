<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class CataloguePresenter
{
    public function category(ProductCategory $category): array
    {
        return ['name' => $category->name, 'url' => route('catalogue.category', $category->slug)];
    }

    public function card(Product $product, bool $preview = false): array
    {
        $cover = $product->coverFile;

        return [
            'name' => $product->name,
            'isDemo' => str_starts_with($product->slug, 'minh-hoa-'),
            'summary' => $product->summary,
            'url' => route('catalogue.show', $product->slug),
            'cover' => $cover && Storage::disk('local')->exists($cover->storage_path) ? [
                'url' => $this->mediaUrl($product, 'cover', $preview),
                'alt' => $cover->alt_text ?? $product->name,
                'srcset' => $preview || ! ResponsiveCover::available() ? [] : array_map(
                    fn (int $width): string => route('catalogue.media', [
                        'slug' => $product->slug, 'kind' => 'cover', 'w' => $width, 'v' => $cover->id,
                    ])." {$width}w",
                    ResponsiveCover::WIDTHS,
                ),
            ] : null,
        ];
    }

    public function product(Product $product, bool $preview = false): array
    {
        return $this->card($product, $preview) + [
            'id' => $product->id,
            'slug' => $product->slug,
            'category' => $this->category($product->category),
            'bodyHtml' => $product->body === null ? null : ArticleMedia::render($product, $this->editorBody($product->body), $preview),
            'unit' => $product->unit,
            'catalogueUrl' => $product->catalogueFile && Storage::disk('local')->exists($product->catalogueFile->storage_path)
                ? $this->mediaUrl($product, 'catalogue', $preview) : null,
        ];
    }

    public function variants(Product $product): array
    {
        return $product->publicVariants->map(fn (ProductVariant $variant): array => [
            'id' => $variant->id,
            'label' => $variant->label,
            'specs' => $variant->specs ?? [],
            'effectiveUnit' => $variant->unit ?? $product->unit,
        ])->all();
    }

    public function editorBody(string $body, bool $textStyles = true): string
    {
        if (filled($body) && ! preg_match('/<\/?[a-z][^>]*>/i', $body)) {
            $paragraphs = preg_split('/\R(?:[\t ]*\R)+/u', $body) ?: [$body];
            $body = implode('', array_map(fn (string $paragraph) => '<p>'.nl2br(e($paragraph), false).'</p>', $paragraphs));
        }

        return $this->cleanBody($body, projectImages: true, textStyles: $textStyles);
    }

    public function cleanBody(string $body, bool $projectImages = false, bool $textStyles = false): string
    {
        $config = (new HtmlSanitizerConfig)
            ->withMaxInputLength(400_000)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowElement('a', ['href', 'title'])
            ->dropElement('script')
            ->blockElement('span')
            ->dropElement('style');

        foreach (['p', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td'] as $element) {
            $config = $config->allowElement($element);
        }

        if ($textStyles) {
            // Tiptap serializes a wrapper around tables. Keep the table and discard the wrapper attributes.
            $config = $config->blockElement('div')->allowElement('span', ['style'])->withAttributeSanitizer(new ArticleStyle);
            foreach (ArticleStyle::ALIGNABLE_ELEMENTS as $element) {
                $config = $config->allowElement($element, ['style']);
            }
        }

        if ($projectImages) {
            $config = $config->allowElement('figure', ['data-project-image', 'data-article-caption']);
        }

        return (new HtmlSanitizer($config))->sanitize($body);
    }

    private function mediaUrl(Product $product, string $kind, bool $preview): string
    {
        return $preview
            ? route('staff.products.media', ['product' => $product, 'kind' => $kind])
            : route('catalogue.media', ['slug' => $product->slug, 'kind' => $kind]);
    }
}
