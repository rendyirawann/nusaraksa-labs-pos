<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\SignupRequest;
use App\Models\Plan;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Pendaftaran toko baru (masa coba 14 hari) dari situs publik.
 */
class SignupController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $plans = Plan::active()->where('is_contact_only', false)->get();
        $selected = $plans->firstWhere('code', $request->query('paket'))
            ?? $plans->firstWhere('is_featured', true)
            ?? $plans->first();

        return view('site.signup', [
            'plans' => $plans,
            'selectedPlan' => old('plan', $selected?->code),
            'businessTypes' => BusinessType::options(),
            'trialDays' => TenantService::TRIAL_DAYS,
        ]);
    }

    public function store(SignupRequest $request, TenantService $tenants): RedirectResponse
    {
        $tenant = $tenants->register($request->tenantData(), $request->ownerData());
        $owner = $tenant->users()->firstOrFail();

        Log::channel('security')->info('Pendaftaran toko baru', [
            'tenant' => $tenant->code,
            'user_id' => $owner->id,
            'ip' => $request->ip(),
        ]);

        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', "Toko {$tenant->name} sudah siap. Masa coba berlaku sampai {$tenant->trial_ends_at?->translatedFormat('d F Y')}.");
    }
}
