<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Table « products » : le catalogue (référence sku, prix, stock).
 * En lecture seule dans cette mission ; il est géré par l'application C# (mission 1).
 * Il reste audité : toute modification du stock faite via Eloquent est tracée.
 */
class Product extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['name', 'sku', 'description', 'price', 'stock'];

    // decimal:2 → le prix est toujours manipulé avec 2 décimales (ex. "19.90")
    protected $casts = ['price' => 'decimal:2'];
}
