<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Packaging;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShopSetupController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();

        if (! $user || (! $user->isPlatformAdmin() && $user->role !== 'owner')) {
            abort(403);
        }

        if (Business::query()->exists()) {
            return redirect('/home')->with('info', 'A shop is already registered.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('businesses', 'email')],
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'region' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($request, $user) {
            $plan = Plan::query()->firstOrCreate(
                ['name' => 'Hardware'],
                [
                    'price' => 0,
                    'duration_months' => 120,
                    'max_items' => 0,
                    'max_users' => 0,
                    'max_branches' => 0,
                    'max_storage_mb' => 0,
                    'max_sms' => 0,
                ]
            );
            $plan->fill([
                'max_items' => 0,
                'max_users' => 0,
                'max_branches' => 0,
                'max_storage_mb' => 0,
                'max_sms' => 0,
            ])->save();

            $owner = User::query()->where('role', 'owner')->orderBy('id')->first() ?? $user;

            $business = Business::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'region' => $request->region,
                'district' => $request->district,
                'contact_person' => $owner->name,
                'plan_id' => $plan->id,
                'operation_mode' => Business::OPERATION_RETAIL,
                'expiry_date' => now()->addYears(10),
                'is_active' => true,
                'pending_approval' => false,
                'registration_source' => 'setup',
                'circulation_balance' => 0,
                'automation_settings' => ['has_main_store' => false],
                'owner_user_id' => $owner->id,
            ]);

            $branch = Branch::createDefaultForBusiness($business->fresh());

            Packaging::create(['business_id' => $business->id, 'name' => 'Piece']);
            Packaging::create(['business_id' => $business->id, 'name' => 'Box']);
            Packaging::create(['business_id' => $business->id, 'name' => 'Set']);

            User::query()->update([
                'business_id' => $business->id,
                'branch_id' => $branch?->id,
            ]);

            // Keep platform admin role, but give shop context.
            $user->refresh();
        });

        return redirect('/home')->with('success', 'Shop registered successfully. You can start adding products and selling.');
    }
}
