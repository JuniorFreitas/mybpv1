{{-- Scripts classicos sincronos (jQuery/Vue/axios/globals) — devem rodar ANTES de funcoes.js e Vue.createApp inline --}}
@if (file_exists(public_path('js/legacy-globals.css')))
    <link rel="stylesheet" href="{{ asset('js/legacy-globals.css') }}">
@endif
@php
    $legacyGlobalsJs = public_path('js/legacy-globals.js');
    $legacyGlobalsVer = is_file($legacyGlobalsJs) ? filemtime($legacyGlobalsJs) : time();
@endphp
@auth
<script>window.MYBP_SESSAO_AUTENTICADA = true;</script>
@endauth
<script src="{{ asset('js/legacy-globals.js') }}?v={{ $legacyGlobalsVer }}"></script>
<script src="{{ asset('js/funcoes.js') }}"></script>
