<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Purchase extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['client_id', 'product_id', 'quantity', 'unit_price', 'purchased_at'];

    protected $casts = ['purchased_at' => 'datetime', 'unit_price' => 'decimal:2'];

    protected $appends = ['total'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getTotalAttribute(): float
    {
        return round($this->quantity * (float) $this->unit_price, 2);
    }
}
