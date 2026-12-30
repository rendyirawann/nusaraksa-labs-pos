<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Menyimpan tenant (toko) yang sedang aktif untuk satu request.
 *
 * Didaftarkan sebagai binding "scoped" sehingga direset setiap request
 * (aman untuk Octane). Bila tidak di-set secara eksplisit oleh middleware,
 * tenant diambil dari user yang login. Dengan begitu route yang lupa
 * memasang middleware tetap terkunci ke toko milik user tersebut.
 */
class TenantContext
{
    private ?Tenant $tenant = null;

    private bool $explicit = false;

    /** Set tenant aktif secara eksplisit (dipakai middleware & job). */
    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->explicit = true;
    }

    /** Lepas tenant eksplisit, kembali ke tenant milik user login. */
    public function forget(): void
    {
        $this->tenant = null;
        $this->explicit = false;
    }

    /** ID tenant aktif, atau null bila tidak ada (Superadmin / console). */
    public function id(): ?int
    {
        if ($this->explicit) {
            return $this->tenant?->getKey();
        }

        $user = Auth::user();

        return $user?->tenant_id !== null ? (int) $user->tenant_id : null;
    }

    /** Model tenant aktif, atau null. */
    public function tenant(): ?Tenant
    {
        if ($this->explicit) {
            return $this->tenant;
        }

        $id = $this->id();

        if ($id === null) {
            return null;
        }

        if ($this->tenant?->getKey() !== $id) {
            $this->tenant = Tenant::find($id);
        }

        return $this->tenant;
    }

    public function check(): bool
    {
        return $this->id() !== null;
    }

    /**
     * Tenant aktif yang wajib ada.
     *
     * @throws HttpException
     */
    public function require(): Tenant
    {
        $tenant = $this->tenant();

        abort_if($tenant === null, 409, 'Pilih toko terlebih dahulu.');

        return $tenant;
    }
}
