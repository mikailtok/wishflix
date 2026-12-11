@if (session('success'))
    <div role="alert" class="alert alert-success my-4">
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="alert alert-error my-4">
        <span>{{ session('error') }}</span>
    </div>
@endif
