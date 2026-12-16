@extends('layouts.public')
@section('title', 'Profil Perusahaan')
@section('content')
<main class="page-main">
@include('partials.page_hero', [
    'pageTag' => 'Tentang Kami',
    'pageHeading' => 'Profil Perusahaan',
    'pageLead' => $companyProfile['company'].' — '.$companyProfile['tagline'],
])

<section class="section profile-section">
    <div class="container">
        <div class="profile-boxes">
            <article class="profile-box profile-box-about">
                <div class="profile-about-head">
                    <img src="{{ asset('assets/images/logo-teleport.png') }}" alt="Teleport.Net" class="profile-about-logo" width="160" height="40">
                    <div>
                        <span class="profile-box-label">Tentang</span>
                        <h3 class="profile-box-title">{{ $companyProfile['company'] }}</h3>
                    </div>
                </div>
                <p class="profile-box-meta">Berdiri sejak {{ $companyProfile['since'] }}</p>
                <p class="profile-box-text">{{ $companyProfile['description'] }}</p>
            </article>
            <article class="profile-box profile-box-vision">
                <span class="profile-box-label">Visi</span>
                <p class="profile-box-text profile-box-quote">{{ $companyProfile['vision'] }}</p>
            </article>
            <article class="profile-box profile-box-mission">
                <span class="profile-box-label">Misi</span>
                <ul class="profile-box-list">
                    @foreach($companyProfile['mission'] as $mission)
                        <li>{{ $mission }}</li>
                    @endforeach
                </ul>
            </article>
        </div>
        <div class="profile-stats">
            @foreach($companyProfile['stats'] as $stat)
                <div class="profile-stat-item">
                    <strong>{{ $stat['value'] }}</strong>
                    <span>{{ $stat['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>
</main>
@endsection
