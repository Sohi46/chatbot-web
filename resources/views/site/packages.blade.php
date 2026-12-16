@extends('layouts.public')
@section('title', 'Paket Internet')
@section('content')
<main class="page-main">
@include('partials.page_hero', [
    'pageTag' => 'Pilihan Paket',
    'pageHeading' => 'Paket Internet Fiber Optik',
    'pageLead' => 'Pilih paket sesuai kebutuhan rumah tangga maupun bisnis Anda',
])

@include('partials.pricing', [
    'pricingCatalog' => $pricingCatalog,
    'paketShowHeader' => false,
    'paketShowMoreLink' => false,
])

@include('partials.section_steps', ['langganan' => $langganan])
</main>
@endsection
