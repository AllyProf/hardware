<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $fillable = [
        'business_id', 
        'category_id', 
        'receiving_packaging_id',
        'units_per_receiving_pack',
        'name', 
        'sku', 
        'brand', 
        'description',
        'current_stock',
        'low_stock_alert_qty',
    ];

    protected static function booted(): void
    {
        static::creating(function (Item $item) {
            if ((int) ($item->low_stock_alert_qty ?? 0) <= 0) {
                $item->low_stock_alert_qty = self::alertQtyFromStock((float) ($item->current_stock ?? 0));
            }
        });

        static::updating(function (Item $item) {
            if (! $item->isDirty('current_stock')) {
                return;
            }

            $old = (float) $item->getOriginal('current_stock');
            $new = (float) $item->current_stock;
            if ($new > $old) {
                $next = self::alertQtyFromStock($new);
                if ($next > (int) ($item->low_stock_alert_qty ?? 0)) {
                    $item->low_stock_alert_qty = $next;
                }
            }
        });
    }

    public static function alertQtyFromStock(float $stock): int
    {
        return max(1, (int) floor($stock / 2));
    }

    public function lowStockAlertQty(): int
    {
        $stored = (int) ($this->low_stock_alert_qty ?? 0);

        return $stored > 0 ? $stored : self::alertQtyFromStock((float) $this->current_stock);
    }

    public function isLowStock(): bool
    {
        $qty = (float) $this->current_stock;

        return $qty > 0 && $qty <= $this->lowStockAlertQty();
    }

    public function scopeLowStock($query)
    {
        return $query->where('current_stock', '>', 0)
            ->whereColumn('current_stock', '<=', 'low_stock_alert_qty');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function receivingPackaging()
    {
        return $this->belongsTo(Packaging::class, 'receiving_packaging_id');
    }

    public function packagings()
    {
        return $this->hasMany(ItemPackaging::class)->orderBy('quantity_per_unit');
    }

    public function baseStockUnitName(): string
    {
        $smallest = $this->packagings->sortBy('quantity_per_unit')->first();

        return $smallest?->packagingType?->name ?? 'Unit';
    }

    public function effectiveQuantityPerUnit(?ItemPackaging $packaging): int
    {
        if (! $packaging) {
            return 1;
        }

        $this->loadMissing('packagings.packagingType');
        $normalizer = app(\App\Services\ItemPackagingNormalizer::class);
        $normalized = $normalizer->normalizeItemPackagings($this, $this->packagings);
        $row = $normalized->first(fn ($r) => $r['packaging']->id === $packaging->id);

        return max(1, (int) ($row['quantity_per_unit'] ?? $packaging->quantity_per_unit));
    }

    public function stockUnitsForPackaging(int $qty, ?ItemPackaging $packaging): float
    {
        return (float) $qty * $this->effectiveQuantityPerUnit($packaging);
    }

    public function stockDisplay(?float $pieces = null): string
    {
        return app(\App\Services\ItemStockDisplayService::class)->format($this, $pieces)['stock_display'];
    }
}
