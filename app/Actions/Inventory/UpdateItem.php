<?php

namespace App\Actions\Inventory;

use App\Domain\Inventory\Items\ItemNames;
use App\Domain\Inventory\Items\ItemPrices;
use App\Domain\Shared\Permission;
use App\Models\Inventory\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Changes what can change on an item: names, flags, prices, active or not.
 * The code, the type and the unit never change here. The audit trail records
 * what changed, with the old and new values.
 */
final class UpdateItem
{
    public function handle(User $actor, Item $item, ItemDetails $details): Item
    {
        Gate::forUser($actor)->authorize(Permission::ITEMS_MANAGE);

        $names = new ItemNames($details->names);
        $prices = ItemPrices::of($details->salePrice, $details->standardCost);

        return DB::transaction(function () use ($item, $names, $prices, $details): Item {
            $locked = Item::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();

            // MySQL stores JSON with its own key order: compare sorted, so an
            // unchanged set of names is never mistaken for a change.
            $current = $locked->names;
            $incoming = $names->names;
            ksort($current);
            ksort($incoming);

            if ($current !== $incoming) {
                $locked->names = $names->names;
            }

            $locked->fill([
                'can_be_purchased' => $details->canBePurchased,
                'can_be_sold' => $details->canBeSold,
                'tracks_stock' => $details->tracksStock,
                'sale_price' => $prices->salePrice?->amount(),
                'standard_cost' => $prices->standardCost?->amount(),
                'is_active' => $details->isActive,
            ])->save();

            return $locked;
        });
    }
}
