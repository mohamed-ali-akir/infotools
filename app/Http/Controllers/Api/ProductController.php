<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Catalogue produits pour l'API (lecture seule). */
class ProductController extends Controller
{
    /** GET /api/v1/products → liste triée par nom, 20 par page (?page=2 pour la suivante) */
    public function index(): AnonymousResourceCollection
    {
        // paginate(20) renvoie les 20 éléments de la page + les infos de pagination
        // (« links », « meta ») ; les produits sont dans la clé « data »
        return ProductResource::collection(Product::orderBy('name')->paginate(20));
    }
}
