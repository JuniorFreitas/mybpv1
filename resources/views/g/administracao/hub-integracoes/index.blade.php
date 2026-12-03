@extends('layouts.sistema')
@section('title', 'Hub de Integrações')
@section('content_header', 'Hub de Integrações')
@section('content')
<hub-integracoes
    :initial-hub-enabled='@json($hubEnabled)'
    :can-manage='@json($canManage)'
    :can-operate='@json($canOperate)'
></hub-integracoes>
@stop
@push('js')
@vite(['resources/js/g/administracao/hub-integracoes/app.js'])
@endpush
