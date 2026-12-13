<form method="GET" action="{{ $aksi }}" class="row g-2 mb-3">
    <div class="col-sm-8 col-md-6 col-lg-4">
        <input type="text" name="q" value="{{ $q }}" class="form-control" maxlength="100"
               placeholder="{{ $placeholder ?? 'Cari...' }}">
    </div>
    <div class="col-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
        @if ($q !== '')
            <a href="{{ $aksi }}" class="btn btn-garis">Reset</a>
        @endif
    </div>
</form>
