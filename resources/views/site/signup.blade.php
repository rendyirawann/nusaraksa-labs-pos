@extends('layouts.site')

@section('title', 'Daftarkan toko, coba gratis ' . $trialDays . ' hari')
@section('meta_description', 'Buat akun Nusaraksa Labs POS untuk kafe, resto, bakery, atau toko Anda. Gratis ' . $trialDays . ' hari, tanpa kartu kredit.')

@section('hide_float_cta', '1')

@php
    $rp = fn ($v) => 'Rp' . number_format((int) $v, 0, ',', '.');
    $input = 'mt-1.5 block w-full rounded-xl border-0 bg-surface px-4 py-3 text-[15px] text-ink ring-1 ring-line placeholder:text-muted focus:ring-2 focus:ring-laut focus:outline-none';
    $label = 'block text-sm font-medium text-ink';
    $err = 'mt-1.5 text-sm text-clay-ink';
@endphp

@section('content')
    <section class="relative overflow-hidden bg-laut-deep text-white">
        <div class="dot-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="container-site relative pb-32 pt-10 sm:pt-14">
            <div class="pointer-events-none absolute right-10 top-6 hidden w-64 lg:block xl:right-16 xl:w-72" aria-hidden="true">
                <x-site.illus.storefront />
                <div class="float-badge bob bob-d2 -left-24 top-[30%]">
                    <span class="float-badge__icon bg-kunyit text-on-kunyit">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="m3.5 8.5 2.8 2.7L12.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span><span class="block text-[11px] text-muted">Tagihan hari ini</span><span class="tabular font-semibold">Rp0</span></span>
                </div>
            </div>
            <p class="text-sm text-white/65"><a href="{{ route('home') }}" class="hover:text-white">Beranda</a> <span aria-hidden="true">/</span> Daftar</p>
            <h1 class="rise mt-4 max-w-2xl text-3xl font-semibold sm:text-[2.6rem] sm:leading-tight">Siapkan toko Anda dalam lima menit.</h1>
            <p class="rise rise-delay mt-4 max-w-xl text-lg text-white/75">Gratis {{ $trialDays }} hari dengan semua fitur paket yang dipilih. Tidak perlu kartu kredit.</p>
        </div>
    </section>

    <section class="pb-20">
        <div class="container-site -mt-24 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
            <form method="POST" action="{{ route('signup.store') }}" class="relative rounded-[var(--radius-card)] bg-surface p-6 shadow-[0_30px_70px_-35px_rgb(8_64_61/0.45)] ring-1 ring-line sm:p-9" novalidate>
                @csrf
                <x-honeypot error-class="mb-6 rounded-xl bg-clay px-4 py-3 text-sm text-clay-ink" />

                <fieldset>
                    <legend class="flex items-center gap-3 text-lg font-semibold">
                        <span class="inline-flex size-7 items-center justify-center rounded-full bg-kunyit text-sm text-on-kunyit">1</span>
                        Tentang toko
                    </legend>

                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="store_name" class="{{ $label }}">Nama toko</label>
                            <input id="store_name" name="store_name" value="{{ old('store_name') }}" required maxlength="120" autocomplete="organization" placeholder="Contoh: Kedai Senja" class="{{ $input }}" @error('store_name') aria-invalid="true" aria-describedby="store_name-error" @enderror>
                            @error('store_name')<p id="store_name-error" class="{{ $err }}">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <span class="{{ $label }}" id="business_type-label">Jenis usaha</span>
                            <div class="mt-2 flex flex-wrap gap-2" role="radiogroup" aria-labelledby="business_type-label">
                                @foreach ($businessTypes as $value => $text)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="business_type" value="{{ $value }}" class="peer sr-only" @checked(old('business_type', 'cafe') === $value)>
                                        <span class="inline-flex rounded-full px-4 py-2 text-sm ring-1 ring-line transition-colors peer-checked:bg-laut peer-checked:text-white peer-checked:ring-laut peer-focus-visible:outline-2 peer-focus-visible:outline-kunyit hover:bg-paper peer-checked:hover:bg-laut">{{ $text }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('business_type')<p class="{{ $err }}">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="city" class="{{ $label }}">Kota <span class="font-normal text-muted">(opsional)</span></label>
                            <input id="city" name="city" value="{{ old('city') }}" maxlength="80" autocomplete="address-level2" placeholder="Contoh: Bandung" class="{{ $input }}">
                            @error('city')<p class="{{ $err }}">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                @if ($plans->isNotEmpty())
                    <fieldset class="mt-10">
                        <legend class="flex items-center gap-3 text-lg font-semibold">
                            <span class="inline-flex size-7 items-center justify-center rounded-full bg-kunyit text-sm text-on-kunyit">2</span>
                            Paket untuk masa coba
                        </legend>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            @foreach ($plans as $plan)
                                <label class="relative cursor-pointer">
                                    <input type="radio" name="plan" value="{{ $plan->code }}" class="peer sr-only" @checked($selectedPlan === $plan->code)>
                                    <span class="block h-full rounded-2xl p-4 ring-1 ring-line transition-colors peer-checked:bg-laut-soft peer-checked:ring-2 peer-checked:ring-laut peer-focus-visible:outline-2 peer-focus-visible:outline-kunyit hover:bg-paper">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="font-semibold">{{ $plan->name }}</span>
                                            <span class="tabular text-sm text-ink-2">{{ $rp($plan->price_monthly) }}/bln</span>
                                        </span>
                                        <span class="mt-1 block text-sm text-ink-2">{{ $plan->tagline }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-3 text-sm text-muted">Selama masa coba tidak ada tagihan. Paket bisa diganti nanti.</p>
                        @error('plan')<p class="{{ $err }}">{{ $message }}</p>@enderror
                    </fieldset>
                @endif

                <fieldset class="mt-10">
                    <legend class="flex items-center gap-3 text-lg font-semibold">
                        <span class="inline-flex size-7 items-center justify-center rounded-full bg-kunyit text-sm text-on-kunyit">{{ $plans->isNotEmpty() ? 3 : 2 }}</span>
                        Akun pemilik
                    </legend>

                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="{{ $label }}">Nama Anda</label>
                            <input id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" class="{{ $input }}" @error('name') aria-invalid="true" @enderror>
                            @error('name')<p class="{{ $err }}">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="no_wa" class="{{ $label }}">Nomor WhatsApp <span class="font-normal text-muted">(opsional)</span></label>
                            <input id="no_wa" name="no_wa" value="{{ old('no_wa') }}" inputmode="tel" maxlength="20" autocomplete="tel" placeholder="08xx" class="{{ $input }}">
                            @error('no_wa')<p class="{{ $err }}">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="email" class="{{ $label }}">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email" class="{{ $input }}" @error('email') aria-invalid="true" @enderror>
                            @error('email')<p class="{{ $err }}">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password" class="{{ $label }}">Kata sandi</label>
                            <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}" @error('password') aria-invalid="true" @enderror>
                            <p class="mt-1.5 text-sm text-muted">Minimal 8 karakter, berisi huruf dan angka.</p>
                            @error('password')<p class="{{ $err }}">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="{{ $label }}">Ulangi kata sandi</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $input }}">
                        </div>
                    </div>
                </fieldset>

                <label class="mt-8 flex items-start gap-3 text-[15px] text-ink-2">
                    <input type="checkbox" name="terms" value="1" class="mt-1 size-4 rounded accent-laut" @checked(old('terms'))>
                    <span>Saya setuju data toko diproses untuk menjalankan layanan ini dan menerima informasi terkait akun lewat email atau WhatsApp.</span>
                </label>
                @error('terms')<p class="{{ $err }}">{{ $message }}</p>@enderror

                <div class="mt-8 flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-ink-2">Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-laut underline underline-offset-4 dark:text-laut-bright">Masuk</a></p>
                    <button type="submit" class="btn btn-laut sm:min-w-56">Buat toko saya</button>
                </div>
            </form>

            <aside class="relative space-y-4">
                <div class="rounded-[var(--radius-card)] bg-kunyit p-7 text-on-kunyit">
                    <h2 class="text-lg font-semibold">Setelah mendaftar</h2>
                    <ol class="mt-4 space-y-4 text-[15px]">
                        @foreach (['Tambahkan kategori dan menu. Foto boleh menyusul.', 'Undang kasir dan dapur dari menu Staf.', 'Buka shift dengan modal awal, lalu terima pesanan pertama.'] as $i => $step)
                            <li class="flex gap-3">
                                <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-on-kunyit text-xs font-semibold text-kunyit">{{ $i + 1 }}</span>
                                <span>{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <div class="rounded-[var(--radius-card)] bg-sage p-7">
                    <h2 class="text-lg font-semibold">Data Anda aman</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-ink-2">Setiap toko hanya bisa membaca datanya sendiri. Kata sandi disimpan dalam bentuk hash dan percobaan masuk dibatasi.</p>
                </div>
                <div class="zigzag-bottom bg-surface px-6 pt-6 font-mono text-[13px] text-ink ring-1 ring-line">
                    <div class="flex justify-between"><span>Masa coba</span><span>{{ $trialDays }} hari</span></div>
                    <div class="flex justify-between"><span>Kartu kredit</span><span>Tidak perlu</span></div>
                    <div class="my-3 border-t border-dashed border-ink/30"></div>
                    <div class="flex justify-between pb-4 font-semibold"><span>Tagihan hari ini</span><span>Rp0</span></div>
                </div>
            </aside>
        </div>
    </section>
@endsection
