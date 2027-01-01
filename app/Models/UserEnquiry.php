<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserEnquiry extends Model
{
    protected $fillable = ['name', 'email', 'subject', 'message'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
