@if (session('status'))
    <div class="alert alert-success alert-dismissible" role="alert">
        <div class="d-flex">
            <div><x-icon name="check" class="me-2" /></div>
            <div>{{ session('status') }}</div>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <div class="d-flex">
            <div><x-icon name="x" class="me-2" /></div>
            <div>{{ session('error') }}</div>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="d-flex">
            <div><x-icon name="x" class="me-2" /></div>
            <div>
                <h4 class="alert-title">{{ __('app.errors.generic') }}</h4>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
