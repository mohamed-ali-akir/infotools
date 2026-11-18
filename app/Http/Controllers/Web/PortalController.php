<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortalController extends Controller
{
    /** Accueil personnalisé : rendez-vous à venir (tous ceux de l'équipe pour le responsable). */
    public function dashboard(Request $request): View
    {
        $appointments = Appointment::visibleTo($request->user())->upcoming()
            ->with(['client:id,name,company', 'user:id,name'])
            ->limit(20)
            ->get();

        return view('dashboard', ['user' => $request->user(), 'appointments' => $appointments]);
    }

    public function products(): View
    {
        return view('products', ['products' => Product::orderBy('name')->paginate(20)]);
    }

    /** Récapitulatif des achats d'un client (son commercial ou le responsable). */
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
