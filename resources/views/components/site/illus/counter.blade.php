{{--
    Ilustrasi meja kasir: tablet kasir, printer struk yang sedang mencetak, kopi mengepul, dan stand QRIS.
    Warna tetap (bukan token tema) karena selalu tampil di atas latar laut-deep.
--}}
<svg {{ $attributes->merge(['class' => 'block h-auto w-full']) }} viewBox="0 0 560 440" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-labelledby="ilus-kasir-judul">
    <title id="ilus-kasir-judul">Meja kasir dengan tablet Nusaraksa POS, printer struk, dan secangkir kopi</title>
    <defs>
        <clipPath id="ilus-kasir-slot"><rect x="420" y="100" width="120" height="201"/></clipPath>
    </defs>

    {{-- Latar --}}
    <circle cx="290" cy="210" r="196" fill="#0E6B66" opacity=".5"/>
    <circle cx="486" cy="84" r="30" fill="#E3A72F"/>
    <circle cx="60" cy="120" r="6" fill="#5FB3AC"/>
    <circle cx="520" cy="200" r="4" fill="#F7F5F1" opacity=".5"/>

    {{-- Tablet kasir --}}
    <path d="M238 306h44l16 54h-76l16-54Z" fill="#2A3433"/>
    <rect x="120" y="110" width="280" height="196" rx="16" fill="#1C1B19"/>
    <rect x="131" y="121" width="258" height="174" rx="8" fill="#F7F5F1"/>
    <path d="M131 129a8 8 0 0 1 8-8h242a8 8 0 0 1 8 8v12H131v-12Z" fill="#08403D"/>
    <rect x="139" y="128" width="40" height="6" rx="3" fill="#F7F5F1" opacity=".85"/>
    <rect x="340" y="128" width="40" height="6" rx="3" fill="#5FB3AC"/>

    @foreach ([[139, 150, '#FBF1DC', true], [192, 150, '#E3F0EE', false], [245, 150, '#F4E4DC', false], [139, 213, '#E6ECDF', false], [192, 213, '#E4E8F0', true], [245, 213, '#FBF1DC', false]] as [$x, $y, $tint, $picked])
        <rect x="{{ $x }}" y="{{ $y }}" width="46" height="56" rx="6" fill="#FFFFFF" stroke="{{ $picked ? '#0E6B66' : '#E7E3DC' }}" stroke-width="{{ $picked ? 2 : 1 }}"/>
        <rect x="{{ $x + 4 }}" y="{{ $y + 4 }}" width="38" height="26" rx="4" fill="{{ $tint }}"/>
        <rect x="{{ $x + 5 }}" y="{{ $y + 36 }}" width="28" height="4" rx="2" fill="#1C1B19" opacity=".7"/>
        <rect x="{{ $x + 5 }}" y="{{ $y + 45 }}" width="18" height="4" rx="2" fill="#8A857D"/>
        @if ($picked)
            <circle cx="{{ $x + 41 }}" cy="{{ $y + 5 }}" r="7" fill="#0E6B66"/>
            <path d="m{{ $x + 38 }} {{ $y + 5 }} 2 2 4-4" stroke="#FFFFFF" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
        @endif
    @endforeach

    {{-- Panel pesanan --}}
    <rect x="300" y="150" width="81" height="137" rx="6" fill="#FFFFFF" stroke="#E7E3DC"/>
    <rect x="307" y="158" width="36" height="5" rx="2.5" fill="#1C1B19"/>
    @foreach ([176, 191, 206] as $ly)
        <rect x="307" y="{{ $ly }}" width="34" height="4" rx="2" fill="#57534E" opacity=".6"/>
        <rect x="356" y="{{ $ly }}" width="18" height="4" rx="2" fill="#57534E" opacity=".6"/>
    @endforeach
    <path d="M307 226h67" stroke="#E7E3DC" stroke-dasharray="3 3"/>
    <rect x="307" y="236" width="22" height="5" rx="2.5" fill="#1C1B19"/>
    <rect x="348" y="236" width="26" height="5" rx="2.5" fill="#1C1B19"/>
    <rect x="307" y="262" width="67" height="17" rx="5" fill="#0E6B66"/>
    <rect x="327" y="268" width="27" height="5" rx="2.5" fill="#FFFFFF"/>

    {{-- Stand QRIS --}}
    <rect x="322" y="316" width="44" height="44" rx="5" fill="#FFFFFF"/>
    <rect x="327" y="321" width="11" height="11" rx="1.5" stroke="#1C1B19" stroke-width="2.4"/>
    <rect x="350" y="321" width="11" height="11" rx="1.5" stroke="#1C1B19" stroke-width="2.4"/>
    <rect x="327" y="344" width="11" height="11" rx="1.5" stroke="#1C1B19" stroke-width="2.4"/>
    <path d="M343 323h3v3h-3zM343 330h3v3h-3zM350 338h3v3h-3zM356 344h4v4h-4zM344 346h3v3h-3zM350 351h3v4h-3zM356 352h4v3h-4z" fill="#1C1B19"/>

    {{-- Printer struk + kertas keluar --}}
    <g clip-path="url(#ilus-kasir-slot)">
        <g class="receipt-out">
            <path d="M446 310V180l4.25-5 4.25 5 4.25-5 4.25 5 4.25-5 4.25 5 4.25-5 4.25 5 4.25-5 4.25 5 4.25-5 4.25 5 4.25-5 4.25 5 4.25-5 4.25 5V310H446Z" fill="#FFFFFF"/>
            <rect x="458" y="190" width="44" height="5" rx="2.5" fill="#1C1B19"/>
            @foreach ([204, 214, 224] as $ly)
                <rect x="454" y="{{ $ly }}" width="28" height="3.5" rx="1.75" fill="#8A857D"/>
                <rect x="490" y="{{ $ly }}" width="16" height="3.5" rx="1.75" fill="#8A857D"/>
            @endforeach
            <path d="M454 236h52" stroke="#1C1B19" stroke-opacity=".35" stroke-dasharray="2 2"/>
            <text x="480" y="262" text-anchor="middle" font-family="ui-monospace, monospace" font-size="15" font-weight="700" fill="#1C1B19">#027</text>
            <rect x="462" y="274" width="36" height="3.5" rx="1.75" fill="#8A857D"/>
        </g>
    </g>
    <rect x="428" y="292" width="104" height="68" rx="12" fill="#2A3433"/>
    <rect x="440" y="298" width="80" height="6" rx="3" fill="#141B1A"/>
    <rect x="442" y="322" width="40" height="5" rx="2.5" fill="#57534E"/>
    <circle class="blink" cx="512" cy="340" r="4" fill="#E3A72F"/>

    {{-- Kopi mengepul --}}
    <path class="steam" d="M54 286c-6-8 6-13 0-22" stroke="#F7F5F1" stroke-opacity=".75" stroke-width="3" stroke-linecap="round"/>
    <path class="steam steam-d1" d="M68 284c-6-8 6-13 0-22" stroke="#F7F5F1" stroke-opacity=".75" stroke-width="3" stroke-linecap="round"/>
    <path class="steam steam-d2" d="M82 286c-6-8 6-13 0-22" stroke="#F7F5F1" stroke-opacity=".75" stroke-width="3" stroke-linecap="round"/>
    <ellipse cx="68" cy="357" rx="48" ry="7" fill="#E7E3DC"/>
    <path d="M100 312c14 0 14 26 0 26" stroke="#F7F5F1" stroke-width="6" stroke-linecap="round"/>
    <path d="M36 296h64v28c0 17-14 30-32 30s-32-13-32-30v-28Z" fill="#F7F5F1"/>
    <rect x="36" y="306" width="64" height="10" fill="#0E6B66"/>

    {{-- Meja --}}
    <rect x="0" y="358" width="560" height="14" rx="4" fill="#F4E4DC"/>
    <rect x="16" y="372" width="528" height="68" fill="#0A4F4B"/>
    <path d="M72 372v68M140 372v68M208 372v68M276 372v68M344 372v68M412 372v68M480 372v68" stroke="#FFFFFF" stroke-opacity=".06" stroke-width="2"/>
</svg>
