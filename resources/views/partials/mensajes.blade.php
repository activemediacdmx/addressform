@if (session('status'))
    <div class="kt-container-fixed mb-5">
        <div class="rounded-lg border border-success/30 bg-success/10 px-4 py-3 text-sm text-success">
            {{ session('status') }}
        </div>
    </div>
@endif

@if (isset($errors) && $errors->any())
    <div class="kt-container-fixed mb-5">
        <div class="rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            <div class="font-medium mb-1">Revisa los siguientes campos:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
