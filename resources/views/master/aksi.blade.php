<div class="d-inline-flex gap-1">
    <a href="{{ $editUrl }}" class="btn btn-garis btn-sm"><i class="bi bi-pencil"></i> Edit</a>

    @isset($statusUrl)
        <form method="POST" action="{{ $statusUrl }}"
              onsubmit="return confirm('{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }} data ini?')">
            @csrf
            <button type="submit" class="btn btn-garis btn-sm">{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
        </form>
    @endisset
</div>
