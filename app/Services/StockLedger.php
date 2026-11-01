<?php

namespace App\Services;

use App\Models\FactInventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class StockLedger
{
    public function setOnHand(Product $product, float $quantity): float
    {
        return DB::transaction(function () use ($product, $quantity) {
            $target = round($quantity, 4);
            $current = $product->stock;
            $delta = round($target - $current, 4);

            if (abs($delta) >= 0.0001) {
                $code = $this->nextMovementCode();
                FactInventoryMovement::create([
                    'movement_code' => $code,
                    'product_id' => $product->id,
                    'movement_date' => now()->toDateString(),
                    'movement_type' => 'STOCK_ADJUSTMENT',
                    'quantity_in' => $delta > 0 ? $delta : 0,
                    'quantity_out' => $delta < 0 ? abs($delta) : 0,
                    'unit_cost' => $product->standard_cost,
                    'reference_type' => 'stock_adjustment',
                    'reference_id' => (string) $product->id,
                    'source_system' => 'stock_adjustment',
                ]);
            }

            $product->offsetUnset('on_hand');

            return $product->stock;
        });
    }

    private function nextMovementCode(): int
    {
        DB::table('inventory_movement_sequences')->insertOrIgnore([
            'name' => 'fact_inventory_movement',
            'last_value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('inventory_movement_sequences')
            ->where('name', 'fact_inventory_movement')
            ->lockForUpdate()
            ->first();
        $latestCode = (int) (DB::table((new FactInventoryMovement)->getTable())->max('movement_code') ?? 0);
        $movementCode = max((int) $sequence->last_value, $latestCode) + 1;

        DB::table('inventory_movement_sequences')
            ->where('id', $sequence->id)
            ->update(['last_value' => $movementCode, 'updated_at' => now()]);

        return $movementCode;
    }
}
