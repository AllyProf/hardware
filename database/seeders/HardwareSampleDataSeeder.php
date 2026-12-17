<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Item;
use App\Models\ItemPackaging;
use App\Models\Packaging;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ItemBarcodeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HardwareSampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $business = Business::query()->orderBy('id')->first();
        if (! $business) {
            $this->command?->error('No business found. Run InitialSetupSeeder first.');

            return;
        }

        $owner = User::query()
            ->where('business_id', $business->id)
            ->where('role', 'owner')
            ->first();

        if ($owner && ! $business->owner_user_id) {
            $business->update(['owner_user_id' => $owner->id]);
        }

        $business->update([
            'name' => 'Hardware Demo Shop',
            'email' => $business->email ?: 'owner@hardware.test',
            'phone' => $business->phone ?: '+255712000001',
            'address' => $business->address ?: 'Moshi, Kilimanjaro, Tanzania',
            'operation_mode' => Business::OPERATION_RETAIL,
            'circulation_balance' => max((float) $business->circulation_balance, 5000000),
            'automation_settings' => array_merge($business->automation_settings ?? [], [
                'has_main_store' => true,
            ]),
            'expiry_date' => now()->addYear(),
        ]);

        if ($business->plan) {
            $maxBranches = (int) $business->plan->max_branches;
            $business->plan->update([
                'max_branches' => $maxBranches === 0 ? 0 : max($maxBranches, 2),
                'max_items' => 0,
                'max_users' => 0,
                'enabled_features' => null,
            ]);
        }

        $pair = Branch::ensureMainAndSellingStock($business->fresh());
        $main = $pair['main'];
        $selling = $pair['selling'];

        $piece = Packaging::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Piece'],
            []
        );
        Packaging::firstOrCreate(['business_id' => $business->id, 'name' => 'Box']);
        Packaging::firstOrCreate(['business_id' => $business->id, 'name' => 'Set']);
        Packaging::firstOrCreate(['business_id' => $business->id, 'name' => 'Packet']);
        Packaging::firstOrCreate(['business_id' => $business->id, 'name' => 'Carton']);

        $suppliers = [
            ['name' => 'Arusha Hardware Supplies', 'contact_person' => 'Juma Ally', 'phone' => '+255712111001', 'address' => 'Arusha'],
            ['name' => 'Kilimanjaro Tools Ltd', 'contact_person' => 'Asha Mwangi', 'phone' => '+255713222002', 'address' => 'Moshi'],
            ['name' => 'Dar Paint & Cement', 'contact_person' => 'Peter Kimaro', 'phone' => '+255714333003', 'address' => 'Dar es Salaam'],
        ];

        foreach ($suppliers as $row) {
            Supplier::firstOrCreate(
                ['business_id' => $business->id, 'name' => $row['name']],
                array_merge($row, ['branch_id' => $main->id])
            );
        }

        $customers = [
            ['name' => 'Walk-in Builder', 'phone' => '+255755100001', 'address' => 'Moshi town'],
            ['name' => 'Maria Joseph', 'phone' => '+255755100002', 'address' => 'Shanty Town'],
            ['name' => 'Kibo Construction', 'phone' => '+255755100003', 'address' => 'Industrial Area'],
            ['name' => 'John Mushi', 'phone' => '+255755100004', 'email' => 'john@example.com'],
            ['name' => 'Neema Hardware Client', 'phone' => '+255755100005'],
        ];

        foreach ($customers as $row) {
            Customer::firstOrCreate(
                ['business_id' => $business->id, 'phone' => $row['phone']],
                array_merge($row, ['is_active' => true])
            );
        }

        $catalog = [
            'Cement & Aggregates' => [
                ['name' => 'Simba Cement 50kg', 'brand' => 'Simba', 'sku' => 'CEM-50', 'cost' => 16000, 'sell' => 18500, 'main' => 120, 'selling' => 40],
                ['name' => 'Twiga Cement 50kg', 'brand' => 'Twiga', 'sku' => 'CEM-TW-50', 'cost' => 15500, 'sell' => 18000, 'main' => 80, 'selling' => 25],
                ['name' => 'River Sand (bag)', 'brand' => null, 'sku' => 'AGG-SAND', 'cost' => 3000, 'sell' => 4500, 'main' => 200, 'selling' => 60],
            ],
            'Paints & Finishes' => [
                ['name' => 'Crown Emulsion White 4L', 'brand' => 'Crown', 'sku' => 'PNT-CE-4L', 'cost' => 22000, 'sell' => 28000, 'main' => 48, 'selling' => 18],
                ['name' => 'Crown Gloss Black 1L', 'brand' => 'Crown', 'sku' => 'PNT-CG-1L', 'cost' => 8500, 'sell' => 11000, 'main' => 60, 'selling' => 20],
                ['name' => 'Paint Brush 3 inch', 'brand' => 'Generic', 'sku' => 'PNT-BR-3', 'cost' => 2500, 'sell' => 4500, 'main' => 100, 'selling' => 35],
            ],
            'Tools' => [
                ['name' => 'Claw Hammer 16oz', 'brand' => 'Stanley', 'sku' => 'TLS-HM-16', 'cost' => 12000, 'sell' => 18000, 'main' => 40, 'selling' => 15],
                ['name' => 'Tape Measure 5m', 'brand' => 'Generic', 'sku' => 'TLS-TM-5', 'cost' => 3500, 'sell' => 6000, 'main' => 80, 'selling' => 30],
                ['name' => 'Screwdriver Set 6pc', 'brand' => 'Generic', 'sku' => 'TLS-SD-6', 'cost' => 8000, 'sell' => 12500, 'main' => 35, 'selling' => 12],
                ['name' => 'Spirit Level 60cm', 'brand' => 'Generic', 'sku' => 'TLS-SL-60', 'cost' => 9000, 'sell' => 14000, 'main' => 25, 'selling' => 8],
            ],
            'Plumbing' => [
                ['name' => 'PVC Pipe 3/4 inch (6m)', 'brand' => 'Generic', 'sku' => 'PLB-PVC-34', 'cost' => 4500, 'sell' => 7000, 'main' => 90, 'selling' => 30],
                ['name' => 'Ball Valve 1/2 inch', 'brand' => 'Generic', 'sku' => 'PLB-BV-12', 'cost' => 3500, 'sell' => 5500, 'main' => 70, 'selling' => 25],
                ['name' => 'Pipe Glue 100ml', 'brand' => 'Tangit', 'sku' => 'PLB-GLUE', 'cost' => 4000, 'sell' => 6500, 'main' => 55, 'selling' => 20],
            ],
            'Electrical' => [
                ['name' => 'Electric Cable 1.5mm (roll)', 'brand' => 'Generic', 'sku' => 'ELC-CB-15', 'cost' => 45000, 'sell' => 58000, 'main' => 30, 'selling' => 10],
                ['name' => 'Socket Outlet Twin', 'brand' => 'Clipsal', 'sku' => 'ELC-SK-2', 'cost' => 5500, 'sell' => 8500, 'main' => 60, 'selling' => 22],
                ['name' => 'LED Bulb 9W', 'brand' => 'Philips', 'sku' => 'ELC-LED-9', 'cost' => 2500, 'sell' => 4000, 'main' => 150, 'selling' => 50],
            ],
            'Fasteners' => [
                ['name' => 'Nails 3 inch (kg)', 'brand' => null, 'sku' => 'FST-NL-3', 'cost' => 4000, 'sell' => 6000, 'main' => 100, 'selling' => 40],
                ['name' => 'Wood Screws Assorted Pack', 'brand' => 'Generic', 'sku' => 'FST-WS-A', 'cost' => 3000, 'sell' => 5000, 'main' => 80, 'selling' => 30],
            ],
        ];

        $barcodes = app(ItemBarcodeService::class);

        foreach ($catalog as $categoryName => $products) {
            $mainCategory = Category::firstOrCreate(
                [
                    'business_id' => $business->id,
                    'branch_id' => $main->id,
                    'name' => $categoryName,
                ],
                ['source_business_type_key' => 'retail']
            );

            $sellingCategory = Category::firstOrCreate(
                [
                    'business_id' => $business->id,
                    'branch_id' => $selling->id,
                    'name' => $categoryName,
                ],
                ['source_business_type_key' => 'retail']
            );

            foreach ($products as $product) {
                $this->seedItem(
                    $business->id,
                    $mainCategory->id,
                    $piece->id,
                    $product,
                    (float) $product['main'],
                    $barcodes,
                    $product['sku']
                );

                $this->seedItem(
                    $business->id,
                    $sellingCategory->id,
                    $piece->id,
                    $product,
                    (float) $product['selling'],
                    $barcodes,
                    $product['sku'].'-S'
                );
            }
        }

        // Clean up old empty Engine/Suspension categories if unused.
        Category::query()
            ->where('business_id', $business->id)
            ->whereIn('name', ['Engine', 'Suspension'])
            ->whereDoesntHave('items')
            ->delete();

        $cashierRole = Role::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Cashier'],
            [
                'permissions' => [
                    'process_sales',
                    'collect_payments',
                    'view_sales_history',
                    'open_shift',
                    'submit_day_closing',
                    'view_inventory',
                    'manage_customers',
                ],
            ]
        );

        User::firstOrCreate(
            ['email' => 'cashier@hardware.test'],
            [
                'name' => 'Demo Cashier',
                'password' => Hash::make('password123'),
                'business_id' => $business->id,
                'branch_id' => $selling->id,
                'role' => 'staff',
                'role_id' => $cashierRole->id,
                'is_active' => true,
            ]
        );

        if ($owner) {
            $owner->update([
                'branch_id' => $owner->branch_id ?: $main->id,
                'password' => $owner->password ?: Hash::make('password123'),
            ]);
        }

        $this->command?->info('Hardware sample data ready.');
        $this->command?->table(
            ['Login', 'Email', 'Password'],
            [
                ['Owner', $owner?->email ?? 'owner@spareparts.com', 'password123'],
                ['Cashier', 'cashier@hardware.test', 'password123'],
            ]
        );
    }

    /**
     * @param  array{name:string,brand:?string,sku:string,cost:float|int,sell:float|int}  $product
     */
    private function seedItem(
        int $businessId,
        int $categoryId,
        int $piecePackagingId,
        array $product,
        float $stock,
        ItemBarcodeService $barcodes,
        string $sku
    ): void {
        $item = Item::firstOrCreate(
            [
                'business_id' => $businessId,
                'sku' => $sku,
            ],
            [
                'category_id' => $categoryId,
                'name' => $product['name'],
                'brand' => $product['brand'],
                'receiving_packaging_id' => $piecePackagingId,
                'units_per_receiving_pack' => 1,
                'current_stock' => 0,
            ]
        );

        if ((int) $item->category_id !== $categoryId) {
            $item->category_id = $categoryId;
        }

        $item->update([
            'name' => $product['name'],
            'brand' => $product['brand'],
            'current_stock' => $stock,
            'receiving_packaging_id' => $piecePackagingId,
            'units_per_receiving_pack' => 1,
        ]);

        $packaging = ItemPackaging::firstOrCreate(
            [
                'item_id' => $item->id,
                'packaging_id' => $piecePackagingId,
            ],
            [
                'quantity_per_unit' => 1,
                'cost_price' => $product['cost'],
                'selling_price' => $product['sell'],
            ]
        );

        $packaging->update([
            'quantity_per_unit' => 1,
            'cost_price' => $product['cost'],
            'selling_price' => $product['sell'],
        ]);

        $barcodes->assignMissingBarcodes($businessId, [$packaging]);
    }
}
