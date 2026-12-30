{{-- Aset tambahan halaman modul (gaya kartu berwarna + helper form AJAX). Aman di-include berkali-kali. --}}
@once
    @push('stylesheets')
        <link href="{{ asset('assets/css/pos-modules.css') }}?v={{ @filemtime(public_path('assets/css/pos-modules.css')) }}" rel="stylesheet" type="text/css" />
    @endpush
    @push('scripts')
        <script src="{{ asset('assets/js/pos-modules.js') }}?v={{ @filemtime(public_path('assets/js/pos-modules.js')) }}"></script>
        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    if (window.toastr) { toastr.error(@json($errors->first())); }
                });
            </script>
        @endif
    @endpush
@endonce
