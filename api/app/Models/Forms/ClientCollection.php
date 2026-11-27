<?php

namespace App\Models\Forms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientCollection extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['token', 'recipient_email'];

    protected function casts(): array
    {
        return [
            'due_at' => 'immutable_datetime',
            'reminded_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'revision' => 'integer',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'submission_id');
    }

    public function shareUrl(): string
    {
        return front_url('collect#' . $this->token);
    }
}
