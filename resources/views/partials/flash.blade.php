@if (session('ok'))
    <div class="alert alert-success mb-5"><x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-success"/><div>{{ session('ok') }}</div></div>
@endif
@if ($errors->any() && ! ($hideErrors ?? false))
    <div class="alert alert-error mb-5">
        <x-heroicon-s-x-circle class="mt-0.5 size-5 shrink-0 text-error"/>
        <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
