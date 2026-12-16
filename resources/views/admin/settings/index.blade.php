@extends('admin.layout')
@section('heading', 'Pengaturan Website')
@section('title', 'Website Config')
@section('subtitle', 'Manajemen logo, favicon, dan identitas visual website')
@section('content')

<div class="card" style="max-width: 600px">
    <h2>Upload Identitas Visual</h2>
    <form method="POST" action="{{ route('admin.settings.uploadImages') }}" enctype="multipart/form-data">
        @csrf
        <div class="form-group">
            <label>Logo Website (format: png, jpg, jpeg)</label>
            <div style="margin-bottom: 1rem">
                <img src="{{ asset('assets/images/logo-teleport.png') }}?v={{ time() }}" alt="Current Logo" style="max-height: 50px; background: #f0f0f0; padding: 5px; border-radius: 4px;">
            </div>
            <input type="file" name="logo" accept="image/png, image/jpeg, image/jpg" class="form-control">
            <small class="text-muted">Disarankan rasio lanskap, latar belakang transparan.</small>
        </div>

        <div class="form-group" style="margin-top: 1.5rem">
            <label>Favicon Website (format: png, ico)</label>
            <div style="margin-bottom: 1rem">
                <img src="{{ asset('favicon.png') }}?v={{ time() }}" alt="Current Favicon" style="max-height: 32px; background: #f0f0f0; padding: 5px; border-radius: 4px;">
            </div>
            <input type="file" name="favicon" accept="image/png, image/x-icon" class="form-control">
            <small class="text-muted">Disarankan rasio 1:1 persegi (contoh: 512x512 pixel).</small>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top: 1rem">Simpan Gambar</button>
    </form>
</div>
@endsection