<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_id', 'kind', 'note', 'from_assignee_id', 'to_assignee_id', 'from_status', 'to_status',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function previousAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_assignee_id');
    }

    public function nextAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_assignee_id');
    }
}
