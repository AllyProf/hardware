<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    public const MAIN_STORE_NAME = 'Store Stock';

    public const SELLING_STOCK_NAME = 'Selling Stock';

    protected $fillable = [
        'owner_user_id',
        'business_id',
        'name',
        'phone',
        'address',
        'location',
        'leader_name',
        'leader_phone',
        'leader_email',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function businesses()
    {
        return $this->belongsToMany(Business::class, 'branch_business')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function servesBusiness(int $businessId): bool
    {
        if ($this->businesses()->where('businesses.id', $businessId)->exists()) {
            return true;
        }

        return (int) $this->business_id === $businessId;
    }

    public function scopeForOwner($query, int $ownerUserId)
    {
        return $query->where('owner_user_id', $ownerUserId);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function isMainStore(): bool
    {
        return (bool) $this->is_default;
    }

    public function isSellingStock(): bool
    {
        if ($this->is_default) {
            return false;
        }

        return strcasecmp((string) $this->name, self::SELLING_STOCK_NAME) === 0
            || str_contains(strtolower((string) $this->name), 'selling');
    }

    public static function createDefaultForBusiness(Business $business, ?string $name = null): self
    {
        if ($business->hasMainStore()) {
            return self::ensureMainAndSellingStock($business, $name)['main'];
        }

        return self::ensureSingleShopLocation($business, $name);
    }

    /**
     * One stock location when Main Store is disabled.
     */
    public static function ensureSingleShopLocation(Business $business, ?string $name = null): self
    {
        $ownerUserId = $business->owner_user_id
            ?: User::query()
                ->where('business_id', $business->id)
                ->where('role', 'owner')
                ->value('id');

        $shop = self::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if (! $shop) {
            $shop = self::create([
                'owner_user_id' => $ownerUserId,
                'business_id' => $business->id,
                'name' => $name ?: 'Shop',
                'address' => $business->address,
                'phone' => $business->phone,
                'is_active' => true,
                'is_default' => true,
            ]);
        } elseif ($shop->is_default && in_array($shop->name, ['Main Branch', 'Main', self::MAIN_STORE_NAME], true)) {
            // Keep existing name if already customized; only normalize legacy defaults when turning off main store.
            if ($shop->name !== 'Shop' && in_array($shop->name, ['Main Branch', 'Main'], true)) {
                $shop->update(['name' => 'Shop']);
            }
        }

        $shop->businesses()->syncWithoutDetaching([
            $business->id => ['is_default' => true],
        ]);

        return $shop->fresh();
    }

    /**
     * Ensure the shop has Main Store (warehouse) + Selling Stock (POS floor).
     *
     * @return array{main: self, selling: self}
     */
    public static function ensureMainAndSellingStock(Business $business, ?string $mainName = null): array
    {
        $ownerUserId = $business->owner_user_id
            ?: User::query()
                ->where('business_id', $business->id)
                ->where('role', 'owner')
                ->value('id');

        $main = self::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if (! $main) {
            $main = self::create([
                'owner_user_id' => $ownerUserId,
                'business_id' => $business->id,
                'name' => $mainName ?: self::MAIN_STORE_NAME,
                'address' => $business->address,
                'phone' => $business->phone,
                'is_active' => true,
                'is_default' => true,
            ]);
        } else {
            if ($main->is_default && in_array($main->name, ['Main Branch', 'Main', 'Shop', 'Main Store'], true)) {
                $main->update(['name' => self::MAIN_STORE_NAME]);
            }
            if (! $main->is_default) {
                $main->update(['is_default' => true]);
            }
            if (! $main->owner_user_id && $ownerUserId) {
                $main->update(['owner_user_id' => $ownerUserId]);
            }
        }

        $main->businesses()->syncWithoutDetaching([
            $business->id => ['is_default' => true],
        ]);

        $selling = self::query()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->where('id', '!=', $main->id)
            ->where(function ($query) {
                $query->where('name', self::SELLING_STOCK_NAME)
                    ->orWhere('name', 'like', '%Selling%');
            })
            ->orderBy('id')
            ->first();

        if (! $selling) {
            $selling = self::query()
                ->where('business_id', $business->id)
                ->where('is_active', true)
                ->where('id', '!=', $main->id)
                ->orderBy('id')
                ->first();
        }

        if (! $selling) {
            $selling = self::create([
                'owner_user_id' => $ownerUserId ?: $main->owner_user_id,
                'business_id' => $business->id,
                'name' => self::SELLING_STOCK_NAME,
                'address' => $business->address,
                'phone' => $business->phone,
                'is_active' => true,
                'is_default' => false,
            ]);
        } elseif (! str_contains(strtolower((string) $selling->name), 'selling')
            && self::query()->where('business_id', $business->id)->where('is_active', true)->count() === 2
        ) {
            // Single extra location → treat it as the selling floor.
            $selling->update(['name' => self::SELLING_STOCK_NAME]);
        }

        $selling->businesses()->syncWithoutDetaching([
            $business->id => ['is_default' => false],
        ]);

        // Main Store + Selling Stock need at least 2 locations on the plan.
        if ($business->plan && (int) $business->plan->max_branches === 1) {
            $business->plan->update(['max_branches' => 2]);
        }

        return [
            'main' => $main->fresh(),
            'selling' => $selling->fresh(),
        ];
    }
}
