<?php

namespace App\Actions\Inventory;

use App\Actions\Core\NextSequenceValue;
use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Inventory\Items\ItemCodeFormat;
use App\Domain\Inventory\Items\ItemNames;
use App\Domain\Inventory\Items\ItemPrices;
use App\Domain\Inventory\Items\ItemType;
use App\Domain\Shared\Exceptions\UnknownUnit;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Unit;
use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;
use App\Models\User;
use App\Support\Settings\DatabaseSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Creates an item with the next code of its type. Everything is checked
 * before a number is taken, so a refused item never uses up a code.
 */
final class CreateItem
{
    public function __construct(
        private readonly DatabaseSettings $settings,
        private readonly NextSequenceValue $sequences,
    ) {}

    public function handle(User $actor, ItemType $type, string $unitCode, ItemDetails $details): Item
    {
        Gate::forUser($actor)->authorize(Permission::ITEMS_MANAGE);

        $names = new ItemNames($details->names);
        $prices = ItemPrices::of($details->salePrice, $details->standardCost);
        $unit = $this->usableUnit($unitCode);
        $format = ItemCodeFormat::forType($type, $this->settings);

        return DB::transaction(function () use ($type, $unit, $names, $prices, $details, $format): Item {
            $sequence = $this->sequences->handle($format->sequenceKey());

            return Item::create([
                'code' => $format->code($sequence),
                'type' => $type,
                'unit_id' => $unit->id,
                'names' => $names->names,
                'can_be_purchased' => $details->canBePurchased,
                'can_be_sold' => $details->canBeSold,
                'tracks_stock' => $details->tracksStock,
                'sale_price' => $prices->salePrice?->amount(),
                'standard_cost' => $prices->standardCost?->amount(),
                'is_active' => $details->isActive,
            ]);
        });
    }

    private function usableUnit(string $code): UnitOfMeasure
    {
        $unit = new Unit($code);

        $row = UnitOfMeasure::where('code', $unit->code)->first() ?? throw UnknownUnit::forUnit($unit);

        if (!$row->is_active) {
            throw InvalidItem::unitInactive($unit->code);
        }

        return $row;
    }
}
