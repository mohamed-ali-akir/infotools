<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table « purchases » : une ligne = un produit acheté par un client
 * (quantité × prix unitaire au moment de l'achat).
 */
class Purchase extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['client_id', 'product_id', 'quantity', 'unit_price', 'purchased_at'];

    protected $casts = ['purchased_at' => 'datetime', 'unit_price' => 'decimal:2'];

    // $appends : ajoute l'attribut calculé « total » au JSON renvoyé par l'API
    protected $appends = ['total'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * ACCESSEUR : une méthode getXxxAttribute() crée un attribut « virtuel » calculé.
     * On écrit $purchase->total comme si c'était une colonne, mais rien n'est stocké en base.
     */
    public function getTotalAttribute(): float
    {
        return round($this->quantity * (float) $this->unit_price, 2);
    }
}
