@extends('layouts.app')
@section('title','CSV Import')
@section('breadcrumb','Inventory / Bulk Import')
@section('content')
<div class="page-header">
    <div>
        <h1>CSV import</h1>
        <p>Validate stock data before importing vehicles</p>
    </div>
    <a class="btn-primary-road" href="{{ route('bulk.sample') }}">
        <i class="bi bi-download"></i> Download sample
    </a>
</div>

<div class="card bulk-import-card">
    <div class="card-body">
        <h2 class="section-title">Upload vehicle CSV</h2>
        <p class="text-muted">Maximum file size: 4 MB. Accepted formats: .csv or .txt.</p>
        <form id="bulkImportForm" method="POST" action="{{ route('bulk.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="bulk-file-row">
                <input class="form-control" type="file" name="csv" accept=".csv,.txt" required>
                <button class="btn-primary-road" type="submit" id="bulkImportButton">
                    <i class="bi bi-cloud-upload"></i> Import CSV
                </button>
            </div>
        </form>
        @if($errors->any())
            <div class="alert alert-danger mt-3">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
    </div>
</div>

@isset($created)
<div class="card mt-3">
    <div class="card-body">
        <h2 class="section-title">{{ count($created) }} vehicles created</h2>
        @if(count($errors))
            <div class="mt-3">
                @foreach($errors as $error)<div class="text-danger">{{ $error }}</div>@endforeach
            </div>
        @else
            <div class="alert alert-success mt-3 mb-0">The CSV import completed successfully.</div>
        @endif
    </div>
</div>
@endisset
@push('scripts')
<script>
document.getElementById('bulkImportForm').addEventListener('submit', function () {
    const button = document.getElementById('bulkImportButton');
    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Importing...';
});
</script>
@endpush
@endsection
