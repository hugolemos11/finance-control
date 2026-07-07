<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NordigenConnection extends Model
{
    use HasFactory;

    protected $table = 'nordigen_connections';

    protected $fillable = [
        'user_id',
        'requisition_id',
        'institution_id',
        'institution_name',
        'status',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'linked_at',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'token_expires_at' => 'datetime',
        'linked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
