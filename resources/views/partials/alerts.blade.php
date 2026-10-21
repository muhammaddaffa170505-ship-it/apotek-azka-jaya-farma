@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center shadow-sm border-0 mb-4" role="alert" style="background-color: #dcfce7; color: #166534; border-left: 4px solid #16a34a !important;">
        <i class="bi bi-check-circle-fill fs-5 me-2 text-success"></i>
        <div class="flex-grow-1">
            <strong>Berhasil!</strong> {{ session('success') }}
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center shadow-sm border-0 mb-4" role="alert" style="background-color: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
        <i class="bi bi-exclamation-triangle-fill fs-5 me-2 text-danger"></i>
        <div class="flex-grow-1">
            <strong>Perhatian / Error!</strong> {{ session('error') }}
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center shadow-sm border-0 mb-4" role="alert" style="background-color: #fef3c7; color: #92400e; border-left: 4px solid #d97706 !important;">
        <i class="bi bi-exclamation-circle-fill fs-5 me-2 text-warning"></i>
        <div class="flex-grow-1">
            <strong>Peringatan!</strong> {{ session('warning') }}
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('info'))
    <div class="alert alert-info alert-dismissible fade show d-flex align-items-center shadow-sm border-0 mb-4" role="alert" style="background-color: #e0f2fe; color: #075985; border-left: 4px solid #0284c7 !important;">
        <i class="bi bi-info-circle-fill fs-5 me-2 text-info"></i>
        <div class="flex-grow-1">
            <strong>Informasi:</strong> {{ session('info') }}
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert" style="background-color: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626 !important;">
        <div class="d-flex align-items-center mb-2">
            <i class="bi bi-x-octagon-fill fs-5 me-2 text-danger"></i>
            <strong>Terdapat kesalahan pada input:</strong>
        </div>
        <ul class="mb-0 ps-4 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
