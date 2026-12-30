<?php

namespace Tests\Feature\Pos;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StoreProfileTest extends ModuleTestCase
{
    public function test_owner_updates_store_profile_with_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->account('owner'))
            ->get(route('pos.store.edit'))
            ->assertOk()
            ->assertSee('Pratinjau struk')
            ->assertSee('Business');

        $this->actingAs($this->account('owner'))
            ->put(route('pos.store.update'), [
                'name' => 'Kedai Senja Baru',
                'business_type' => 'restaurant',
                'phone' => '0812 3456 789',
                'email' => 'halo@kedai.test',
                'address' => 'Jl. Mawar 1',
                'city' => 'Bandung',
                'tax_percent' => '11,5',
                'service_percent' => '5',
                'use_tables' => '0',
                'receipt_header' => 'Selamat datang',
                'receipt_footer' => 'Wi-Fi: senja123',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200)->size(200),
            ])
            ->assertRedirect(route('pos.store.edit'))
            ->assertSessionHas('success');

        $tenant = $this->tenant->fresh();
        $this->assertSame('Kedai Senja Baru', $tenant->name);
        $this->assertSame(11.5, $tenant->tax_percent);
        $this->assertFalse($tenant->use_tables);
        $this->assertStringStartsWith("tenants/{$tenant->id}/", $tenant->logo);
        Storage::disk('public')->assertExists($tenant->logo);
    }

    public function test_svg_logo_and_bad_percent_are_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->account('owner'))
            ->from(route('pos.store.edit'))
            ->put(route('pos.store.update'), [
                'name' => 'Kedai',
                'business_type' => 'cafe',
                'tax_percent' => '120',
                'service_percent' => '0',
                'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            ])
            ->assertRedirect(route('pos.store.edit'))
            ->assertSessionHasErrors(['logo', 'tax_percent']);
    }

    public function test_cashier_cannot_open_store_settings(): void
    {
        $this->actingAs($this->account('kasir'))->get(route('pos.store.edit'))->assertForbidden();
    }
}
