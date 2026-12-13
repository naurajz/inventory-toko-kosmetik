@extends('layouts.app')
@section('content')
<h4 class="mb-3">{{ $judul }}</h4>

<div class="row g-3">
    @foreach ($kartu as $k)
        <div class="col-md-4 col-sm-6">
            <a href="{{ route($k['route'], $k['param']) }}" class="kartu-dashboard card p-3 h-100 text-decoration-none">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted">{{ $k['label'] }}</div>
                        <div class="kartu-angka">
                            @if ($k['nilai'] === null)
                                -
                            @elseif ($k['rupiah'])
                                Rp{{ number_format($k['nilai'], 0, ',', '.') }}
                            @else
                                {{ number_format($k['nilai'], 0, ',', '.') }}
                            @endif
                        </div>
                    </div>
                    <i class="bi bi-{{ $k['ikon'] }} kartu-ikon"></i>
                </div>
            </a>
        </div>
    @endforeach
</div>
@endsection
