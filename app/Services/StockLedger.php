<?php

namespace App\Services;

use App\Exceptions\InsufficientWarehouseStock;
use App\Models\FactInventoryMovement;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class StockLedger
{
    public function setOnHand(Product $product, float $quantity, int $warehouseId): float
    {
        return DB::transaction(function () use ($product, $quantity, $warehouseId) {
            Product::query()->whereKey($product->id)->lockForUpdate()->first();
            $target = round($quantity, 4);
            $current = $this->warehouseOnHand($product->id, $warehouseId, lock: true);
            $delta = round($target - $current, 4);

            if (abs($delta) >= 0.0001) {
                $this->recordMovement($product, [
                    'warehouse_id' => $warehouseId,
                    'movement_date' => now()->toDateString(),
                    'movement_type' => 'STOCK_ADJUSTMENT',
                    'quantity_in' => $delta > 0 ? $delta : 0,
                    'quantity_out' => $delta < 0 ? abs($delta) : 0,
                    'reference_type' => 'stock_adjustment',
                    'reference_id' => (string) $product->id,
                    'source_system' => 'stock_adjustment',
                ]);
            }

            return $this->warehouseOnHand($product->id, $warehouseId);
        });
    }

    public function onHandAt(int $productId, int $warehouseId): float
    {
        return $this->warehouseOnHand($productId, $warehouseId);
    }

    public function transferBetweenWarehouses(
        Product $product,
        int $fromWarehouseId,
        int $toWarehouseId,
        float $quantity,
        string $referenceId,
        string $movementDate,
    ): void {
        $quantity = round($quantity, 4);
        $available = $this->warehouseOnHand($product->id, $fromWarehouseId, lock: true);

        if (round($quantity - $available, 4) > 0) {
            throw new InsufficientWarehouseStock($product, $available);
        }

        $this->recordMovement($product, [
            'warehouse_id' => $fromWarehouseId,
            'movement_date' => $movementDate,
            'movement_type' => 'TRANSFER_OUT',
            'quantity_in' => 0,
            'quantity_out' => $quantity,
            'reference_type' => 'stock_transfer',
            'reference_id' => $referenceId,
            'source_system' => 'stock_transfer',
        ]);
        $this->recordMovement($product, [
            'warehouse_id' => $toWarehouseId,
            'movement_date' => $movementDate,
            'movement_type' => 'TRANSFER_IN',
            'quantity_in' => $quantity,
            'quantity_out' => 0,
            'reference_type' => 'stock_transfer',
            'reference_id' => $referenceId,
            'source_system' => 'stock_transfer',
        ]);
    }

    private function warehouseOnHand(int $productId, int $warehouseId, bool $lock = false): float
    {
        $query = FactInventoryMovement::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId);

        if ($lock) {
            $rows = $query->lockForUpdate()->get(['quantity_in', 'quantity_out']);

            return round($rows->sum(fn ($row) => (float) $row->quantity_in - (float) $row->quantity_out), 4);
        }

        return round((float) $query->sum(DB::raw('COALESCE(quantity_in, 0) - COALESCE(quantity_out, 0)')), 4);
    }

    private function recordMovement(Product $product, array $attributes): void
    {
        FactInventoryMovement::create([
            'movement_code' => $this->nextMovementCode(),
            'product_id' => $product->id,
            'unit_cost' => $product->standard_cost,
            ...$attributes,
        ]);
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
