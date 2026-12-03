@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'help' => null])
@php($id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name)))
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->except("id")->merge(['class' => 'input'.($errors->has($name) ? ' input-error' : ''), 'rows' => 3]) }}>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'password')
        <div class="relative">
            <input id="{{ $id }}" name="{{ $name }}" type="password" {{ $attributes->except("id")->merge(['class' => 'input pr-10'.($errors->has($name) ? ' input-error' : '')]) }}>
            <button type="button" data-toggle-password="{{ $id }}" class="absolute inset-y-0 right-0 grid w-10 place-items-center text-muted hover:text-ink" tabindex="-1" aria-label="{{ __('Tampilkan kata sandi') }}">
                <x-heroicon-o-eye data-eye class="size-4"/><x-heroicon-o-eye-slash data-eye-off class="hidden size-4"/>
            </button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->except("id")->merge(['class' => 'input'.($errors->has($name) ? ' input-error' : '')]) }}>
    @endif
    @error($name)<p class="error-text">{{ $message }}</p>@else @if($help)<p class="help">{{ $help }}</p>@endif @enderror
</div>
