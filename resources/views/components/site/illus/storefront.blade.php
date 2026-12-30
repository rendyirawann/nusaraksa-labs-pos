{{-- Ilustrasi kedai kecil dengan papan "Buka". Warna tetap karena tampil di atas latar laut. --}}
<svg {{ $attributes->merge(['class' => 'block h-auto w-full']) }} viewBox="0 0 360 280" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-labelledby="ilus-kedai-judul">
    <title id="ilus-kedai-judul">Kedai kecil yang baru buka</title>

    <circle cx="180" cy="150" r="128" fill="#0A4F4B" opacity=".55"/>

    {{-- Bangunan --}}
    <rect x="58" y="92" width="244" height="168" rx="6" fill="#F7F5F1"/>
    <rect x="58" y="64" width="244" height="30" rx="6" fill="#08403D"/>
    <rect x="128" y="72" width="104" height="14" rx="7" fill="#E3A72F"/>

    {{-- Kanopi bergaris --}}
    @foreach (range(0, 7) as $i)
        <path d="M{{ 50 + $i * 32.5 }} 94h32.5v20a16.25 16.25 0 0 1-32.5 0v-20Z" fill="{{ $i % 2 ? '#F7F5F1' : '#E3A72F' }}" stroke="#08403D" stroke-opacity=".12"/>
    @endforeach

    {{-- Jendela dengan tablet kasir --}}
    <rect x="76" y="140" width="128" height="86" rx="6" fill="#E3F0EE" stroke="#0E6B66" stroke-opacity=".25"/>
    <rect x="100" y="164" width="62" height="42" rx="5" fill="#1C1B19"/>
    <rect x="104" y="168" width="54" height="34" rx="3" fill="#F7F5F1"/>
    <rect x="108" y="172" width="14" height="12" rx="2" fill="#FBF1DC"/>
    <rect x="124" y="172" width="14" height="12" rx="2" fill="#E6ECDF"/>
    <rect x="142" y="172" width="12" height="26" rx="2" fill="#FFFFFF" stroke="#E7E3DC"/>
    <rect x="108" y="187" width="30" height="11" rx="2" fill="#0E6B66"/>
    <path d="M123 206h16l4 12h-24l4-12Z" fill="#2A3433"/>
    <rect x="76" y="218" width="128" height="8" fill="#F4E4DC"/>

    {{-- Pintu + papan Buka --}}
    <rect x="222" y="140" width="62" height="120" rx="4" fill="#0E6B66"/>
    <circle cx="272" cy="204" r="3.5" fill="#E3A72F"/>
    <g class="bob-slow" style="transform-box: fill-box; transform-origin: top center;">
        <path d="M243 150l10-10 10 10" stroke="#F7F5F1" stroke-width="1.5"/>
        <rect x="231" y="150" width="44" height="20" rx="4" fill="#F7F5F1"/>
        <text x="253" y="164" text-anchor="middle" font-family="'Plus Jakarta Sans', sans-serif" font-size="10" font-weight="700" fill="#08403D">BUKA</text>
    </g>

    {{-- Tanaman & tanah --}}
    <rect x="30" y="258" width="300" height="6" rx="3" fill="#F4E4DC"/>
    <path d="M312 258v-26" stroke="#46603A" stroke-width="3" stroke-linecap="round"/>
    <ellipse cx="304" cy="236" rx="10" ry="5" transform="rotate(-35 304 236)" fill="#A9C79A"/>
    <ellipse cx="320" cy="242" rx="10" ry="5" transform="rotate(30 320 242)" fill="#A9C79A"/>
    <rect x="302" y="246" width="20" height="14" rx="3" fill="#8C3B1E"/>
</svg>
