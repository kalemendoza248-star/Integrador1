<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushSubscription extends Model
{
    protected $table = 'push_subscriptions';

    protected $fillable = [
        'pedido_id',
        'endpoint',
        'endpoint_hash',
        'public_key',
        'auth_token',
        'active',
    ];

    protected $casts = [
        'pedido_id' => 'integer',
        'active' => 'boolean',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }
}
