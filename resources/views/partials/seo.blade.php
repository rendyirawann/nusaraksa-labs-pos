{{--
    Blok SEO halaman publik: meta dasar dari partials.meta + robots yang
    sadar lingkungan + JSON-LD per halaman lewat @push('jsonld').
    Di luar production halaman selalu noindex (kecuali SEO_INDEX_NON_PRODUCTION=true).
--}}
@include('partials.meta')
@stack('jsonld')
