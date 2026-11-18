<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['name', 'sku', 'description', 'price', 'stock'];

    protected $casts = ['price' => 'decimal:2'];
}
