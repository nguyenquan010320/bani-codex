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
            'bodyHtml' => $product->body === null ? null : $this->cleanBody($product->body),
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

    public function cleanBody(string $body, bool $projectImages = false): string
    {
        $config = (new HtmlSanitizerConfig)
            ->withMaxInputLength(400_000)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowElement('a', ['href', 'title'])
            ->dropElement('script')
            ->dropElement('style');

        foreach (['p', 'br', 'h2', 'h3', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td'] as $element) {
            $config = $config->allowElement($element);
        }

        if ($projectImages) {
            $config = $config->allowElement('figure', ['data-project-image']);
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
