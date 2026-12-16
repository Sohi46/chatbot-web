@extends('layouts.public')
@section('title', 'Promo')
@section('content')
<main class="page-main">
@include('partials.page_hero', [
    'pageTag' => 'Penawaran Spesial',
    'pageHeading' => 'Promo & Diskon Terbaru',
    'pageLead' => 'Klaim promo berlangganan internet Teleport',
])

@include('partials.section_promo', [
    'promos' => $promos,
    'promoShowHeader' => false,
    'promoShowMoreLink' => false,
])
</main>
@endsection
