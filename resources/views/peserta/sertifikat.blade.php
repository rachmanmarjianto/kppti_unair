@extends('layout.layout')

@section('title', 'Sertifikat')

@section('page-css')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" type="text/css" />
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Sertifikat</li>
@endsection

@section('content')
    <div class="col-lg-12 col-md-12 layout-spacing">
        <div class="statbox widget box box-shadow">
            <div class="widget-header">
                <div class="row">
                    <div class="col-xl-12 col-md-12 col-sm-12 col-12">
                        <h4>Sertifikat</h4>
                    </div>
                </div>
            </div>
            <div class="widget-content widget-content-area">
                @if($kelompokSertifikat->isEmpty())
                    <div class="alert alert-warning mb-0" role="alert">
                        Sertifikat Anda belum tersedia. Silakan hubungi panitia jika Anda merasa seharusnya sudah menerima sertifikat.
                    </div>
                @else
                    <p>Klik tautan di bawah ini untuk mengunduh sertifikat Anda. Tautan akan terbuka di tab baru.</p>

                    @foreach($kelompokSertifikat as $kelompok)
                        <div class="row mb-3">
                            <div class="col-12 col-sm-3 fw-bold">{{ $kelompok['label'] }}</div>
                            <div class="col-12 col-sm-9">
                                <ul class="list-unstyled mb-0">
                                    @foreach($kelompok['links'] as $link)
                                        <li class="mb-2">
                                            <a href="{{ $link }}" class="text-primary text-decoration-underline" target="_blank" rel="noopener noreferrer">
                                                <i class="fa-solid fa-download me-1"></i>{{ $kelompok['links']->count() > 1 ? 'sertifikat_'.$loop->iteration : 'Download Sertifikat' }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
@endsection
