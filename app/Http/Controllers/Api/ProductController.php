<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

/** Catalogue produits pour l'API (lecture seule). */
class ProductController extends Controller
{
    /** GET /api/products → liste triée par nom, 20 par page (?page=2 pour la suivante) */
    public function index(): JsonResponse
    {
        // paginate(20) renvoie les 20 éléments de la page + les infos de pagination
        // (total, page courante, lien suivant...) ; les produits sont dans la clé « data »
        return response()->json(Product::orderBy('name')->paginate(20));
    }
}
