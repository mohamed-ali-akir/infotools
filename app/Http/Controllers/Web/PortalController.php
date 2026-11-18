<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortalController extends Controller
{
    /** Accueil personnalisé : rendez-vous à venir du commercial. */
    public function dashboard(Request $request): View
    {
        $appointments = $request->user()->appointments()
            ->with('client:id,name,company')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(10)
            ->get();

        return view('dashboard', ['user' => $request->user(), 'appointments' => $appointments]);
    }

    public function products(): View
    {
        return view('products', ['products' => Product::orderBy('name')->paginate(20)]);
    }

    public function clients(Request $request): View
    {
        return view('clients.index', ['clients' => $request->user()->clients()->orderBy('name')->paginate(20)]);
    }

    /** Récapitulatif des achats d'un client (réservé à son commercial). */
    public function purchases(Client $client): View
    {
        Gate::authorize('view', $client);

        $purchases = $client->purchases()->with('product:id,name,sku')->orderByDesc('purchased_at')->get();

        return view('clients.purchases', [
            'client' => $client,
            'purchases' => $purchases,
            'total' => $purchases->sum('total'),
        ]);
    }
}
