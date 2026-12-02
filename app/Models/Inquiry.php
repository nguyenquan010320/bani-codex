<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    private const CODE_PREFIX = 'BG-';

    public const STATUSES = [
        'new' => 'Mới',
        'in_progress' => 'Đang xử lý',
        'completed' => 'Hoàn tất',
    ];

    public const NOTIFICATION_STATUSES = [
        'pending' => 'Chờ gửi',
        'sending' => 'Đang gửi',
        'sent' => 'Đã gửi',
        'failed' => 'Gửi lỗi',
    ];

    protected $fillable = [
        'type', 'name', 'phone', 'email', 'message', 'product_id', 'product_variant_id',
        'product_name_snapshot', 'variant_label_snapshot', 'variant_specs_snapshot', 'unit_snapshot',
        'submission_token', 'submission_hash', 'status',
    ];

    protected $hidden = ['submission_token', 'submission_hash', 'notification_last_error'];

    protected $casts = [
        'variant_specs_snapshot' => 'array',
        'notification_started_at' => 'datetime',
        'notification_sent_at' => 'datetime',
    ];

    protected $attributes = ['status' => 'new', 'notification_status' => 'pending', 'notification_attempts' => 0];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(InquiryEvent::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('admin')) {
            return $query;
        }

        return $query->where(function (Builder $visible) use ($user): void {
            $visible->where('assignee_id', $user->id)
                ->orWhere(fn (Builder $unassigned) => $unassigned->whereNull('assignee_id')->where('status', 'new'));
        });
    }

    public function scopeMatchingKeyword(Builder $query, string $keyword): Builder
    {
        if (preg_match('/^'.self::CODE_PREFIX.'([1-9][0-9]*)$/iD', $keyword, $code)) {
            return $query->whereKey(filter_var($code[1], FILTER_VALIDATE_INT) ?: 0);
        }

        $literal = '%'.strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $phone = preg_match('/^[0-9+().\s-]+$/Du', $keyword) ? preg_replace('/[^0-9]/', '', $keyword) : '';

        return $query->where(function (Builder $matches) use ($literal, $phone): void {
            $matches->whereRaw("name LIKE ? ESCAPE '!'", [$literal])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$literal]);
            if ($phone !== '') {
                $separators = [' ', '-', '.', '(', ')', '+', "\t", "\u{00A0}"];
                $number = array_reduce($separators, fn (string $column) => "REPLACE($column, ?, '')", 'phone');
                $matches->orWhereRaw("$number LIKE ?", [...$separators, '%'.$phone.'%']);
            }
        });
    }

    public function code(): string
    {
        return self::CODE_PREFIX.$this->getKey();
    }

    public function canRetryNotification(): bool
    {
        return in_array($this->notification_status, ['pending', 'failed'], true)
            || ($this->notification_status === 'sending' && $this->notification_started_at?->lte(
                now()->subSeconds(max((int) config('bani.inquiry_mail_retry_after'), (int) config('mail.mailers.smtp.timeout') + 5))
            ));
    }
}
