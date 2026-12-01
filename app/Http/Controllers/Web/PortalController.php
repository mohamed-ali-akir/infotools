<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pages de consultation du portail : accueil, produits, achats d'un client.
 * Chaque méthode prépare les données puis appelle view('nom', [...]) : Laravel affiche
 * le fichier resources/views/nom.blade.php en lui passant les variables du tableau.
 */
class PortalController extends Controller
{
    /**
     * GET /dashboard → accueil : RDV à venir (tous ceux de l'équipe pour le responsable), 20 par page.
     * Avant, seuls les 20 premiers étaient affichés, sans page suivante : les RDV suivants
     * n'apparaissaient nulle part sur le portail (/rendez-vous ne montre que les RDV passés).
     */
    public function dashboard(Request $request): View
    {
        $appointments = Appointment::visibleTo($request->user())->upcoming()
            ->with(['client:id,name,company', 'user:id,name']) // charge client et commercial d'un coup
            ->paginate(20);

        return view('dashboard', ['user' => $request->user(), 'appointments' => $appointments]);
    }

    /** GET /produits → catalogue (resources/views/products.blade.php) */
    public function products(): View
    {
        return view('products', ['products' => Product::orderBy('name')->paginate(20)]);
    }

    /** GET /clients/{client}/achats → récapitulatif des achats (son commercial ou le responsable) */
    public function purchases(Client $client): View
    {
        Gate::authorize('view', $client); // sinon 403

        $purchases = $client->purchaseHistory(); // même requête que l'API (voir Client)

        return view('clients.purchases', [ // « clients.purchases » = clients/purchases.blade.php
            'client' => $client,
            'purchases' => $purchases,
            'total' => $purchases->sum('total'),
        ]);
    }
}
