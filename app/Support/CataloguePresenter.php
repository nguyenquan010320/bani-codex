<?php

namespace App\Support;

use App\Models\MediaFile;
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
        $article = $product->body === null
            ? ['html' => null, 'images' => []]
            : ArticleMedia::renderWithImages($product, $this->editorBody($product->body), $preview);

        $disk = Storage::disk('local');
        $gallery = $product->galleryImages->filter(fn (MediaFile $image) => $disk->exists($image->storage_path))
            ->map(fn (MediaFile $image): array => $this->galleryImage($product, $image, $preview))
            ->all();

        return $this->card($product, $preview) + [
            'id' => $product->id,
            'slug' => $product->slug,
            'category' => $this->category($product->category),
            'bodyHtml' => $article['html'],
            'galleryImages' => array_values(array_filter(
                $gallery ?: $article['images'],
                fn (array $image): bool => (int) $image['id'] !== (int) $product->cover_file_id,
            )),
            'unit' => $product->unit,
            'catalogueUrl' => $product->catalogueFile && $disk->exists($product->catalogueFile->storage_path)
                ? url()->query($this->mediaUrl($product, 'catalogue', $preview), ['view' => 1]) : null,
        ];
    }

    public function quoteProduct(Product $product): array
    {
        $card = $this->card($product);
        if (!$card['cover']) {
            $disk = Storage::disk('local');
            $image = $product->galleryImages()->get()->first(fn (MediaFile $file): bool => $disk->exists($file->storage_path));
            if ($image) {
                $card['cover'] = $this->galleryImage($product, $image, false);
            }
        }

        return $card + ['id' => $product->id, 'unit' => $product->unit];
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

    private function galleryImage(Product $product, MediaFile $image, bool $preview): array
    {
        $url = $preview
            ? route('staff.products.gallery-media', ['product' => $product->id, 'file' => $image->id])
            : route('catalogue.gallery-media', ['slug' => $product->slug, 'file' => $image->id]);

        return [
            'id' => $image->id,
            'url' => $url,
            'alt' => $image->alt_text ?: $product->name,
            'srcset' => $preview || ! ResponsiveCover::available() ? [] : array_map(
                fn (int $width): string => url()->query($url, ['w' => $width])." {$width}w",
                ResponsiveCover::WIDTHS,
            ),
        ];
    }

    private function mediaUrl(Product $product, string $kind, bool $preview): string
    {
        return $preview
            ? route('staff.products.media', ['product' => $product, 'kind' => $kind])
            : route('catalogue.media', ['slug' => $product->slug, 'kind' => $kind]);
    }
}
