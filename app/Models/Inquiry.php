<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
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

    public function code(): string
    {
        return 'BG-'.$this->getKey();
    }

    public function canRetryNotification(): bool
    {
        return in_array($this->notification_status, ['pending', 'failed'], true)
            || ($this->notification_status === 'sending' && $this->notification_started_at?->lte(
                now()->subSeconds(max((int) config('bani.inquiry_mail_retry_after'), (int) config('mail.mailers.smtp.timeout') + 5))
            ));
    }
}
