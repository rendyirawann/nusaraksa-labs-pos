<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Store\StoreProfileRequest;
use App\Support\ActivityRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Profil toko: identitas, logo, pajak & layanan, serta teks struk.
 */
class StoreController extends Controller
{
    public function __construct(private readonly TenantContext $context) {}

    public function edit(): View
    {
        $tenant = $this->context->require()->load('plan');

        return view('backend.pos.store.edit', [
            'tenant' => $tenant,
            'businessTypes' => BusinessType::options(),
        ]);
    }

    public function update(StoreProfileRequest $request): RedirectResponse
    {
        $tenant = $this->context->require();
        $data = Arr::except($request->validated(), ['logo', 'remove_logo']);
        $data['use_tables'] = $request->boolean('use_tables');

        $oldLogo = $tenant->logo;

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store("tenants/{$tenant->id}", 'public');
        } elseif ($request->boolean('remove_logo')) {
            $data['logo'] = null;
        }

        $before = $tenant->only(array_keys($data));
        $tenant->update($data);
        $changes = $tenant->getChanges();
        unset($changes['updated_at']);

        if (array_key_exists('logo', $data) && $oldLogo && $oldLogo !== $tenant->logo) {
            Storage::disk('public')->delete($oldLogo);
        }

        if ($changes !== []) {
            ActivityRecorder::updated('toko', "Mengubah profil toko {$tenant->name}", Arr::only($before, array_keys($changes)), $changes, $tenant);
        }

        return redirect()->route('pos.store.edit')->with('success', 'Profil toko disimpan.');
    }
}
