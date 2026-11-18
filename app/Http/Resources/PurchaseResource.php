<?php

namespace App\Http\Resources;

use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ligne d'achat au format API (récapitulatif des achats d'un client).
 *
 * @mixin Purchase
 */
class PurchaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'purchased_at' => $this->purchased_at->toDateString(), // 2026-10-17
            'quantity' => $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'total' => $this->total, // attribut calculé (voir Purchase::getTotalAttribute)
            'product' => $this->whenLoaded('product', fn () => [
                'id' => $this->product->id,
                'name' => $this->product->name,
                'sku' => $this->product->sku,
            ]),
        ];
    }
}
