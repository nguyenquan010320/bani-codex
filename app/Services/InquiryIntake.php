<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InquiryIntake
{
    public function submit(string $type, string $token, array $input): Inquiry
    {
        $data = [
            'type' => $type,
            'name' => $input['name'],
            'phone' => $input['phone'] ?? null,
            'email' => $input['email'] ?? null,
            'message' => $input['message'] ?? null,
            'product_id' => isset($input['product_id']) ? (int) $input['product_id'] : null,
            'product_variant_id' => isset($input['product_variant_id']) ? (int) $input['product_variant_id'] : null,
        ];
        $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        if ($existing = $this->replay($token, $hash)) {
            return $existing;
        }

        try {
            return DB::transaction(fn () => Inquiry::create($data + [
                'submission_token' => $token,
                'submission_hash' => $hash,
            ] + ($type === 'quote' ? $this->snapshot($data['product_id'], $data['product_variant_id']) : [])), 3);
        } catch (UniqueConstraintViolationException|ValidationException $exception) {
            return $this->replay($token, $hash) ?? throw $exception;
        }
    }

    private function replay(string $token, string $hash): ?Inquiry
    {
        $inquiry = Inquiry::query()->where('submission_token', $token)->first();
        if ($inquiry && ! hash_equals($inquiry->submission_hash, $hash)) {
            throw ValidationException::withMessages([
                'submission_token' => 'Biểu mẫu này đã được dùng. Kiểm tra nội dung rồi gửi lại bằng biểu mẫu mới.',
            ]);
        }

        return $inquiry;
    }

    private function snapshot(int $productId, ?int $variantId): array
    {
        $categoryId = Product::query()->whereKey($productId)->value('category_id');
        $category = $categoryId ? ProductCategory::query()->lockForUpdate()->find($categoryId) : null;
        $product = $category?->is_active ? Product::query()->lockForUpdate()->find($productId) : null;

        if (! $product || $product->status !== 'published' || $product->category_id !== $category->id) {
            throw ValidationException::withMessages([
                'product_id' => 'Sản phẩm hiện không nhận báo giá. Bạn có thể kiểm tra lại hoặc liên hệ tư vấn.',
            ]);
        }

        $options = $product->publicVariants()->lockForUpdate()->get();
        $variant = $variantId === null ? null : $options->firstWhere('id', $variantId);

        if (! $variant && ($variantId !== null || $options->isNotEmpty())) {
            throw ValidationException::withMessages([
                'product_variant_id' => $options->isEmpty()
                    ? 'Hiện không còn quy cách hiển thị. Kiểm tra và gửi lại yêu cầu ở cấp sản phẩm.'
                    : 'Vui lòng chọn một quy cách đang hiển thị của sản phẩm.',
            ]);
        }

        return [
            'product_name_snapshot' => $product->name,
            'variant_label_snapshot' => $variant?->label,
            'variant_specs_snapshot' => $variant?->specs,
            'unit_snapshot' => $variant?->unit ?? $product->unit,
        ];
    }
}
