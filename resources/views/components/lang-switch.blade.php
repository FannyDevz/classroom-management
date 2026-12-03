@props(['dark' => false, 'up' => false])
@php($cur = app()->getLocale())
<div class="relative">
    <button type="button" data-dropdown="menu-lang-{{ $attributes->get('id', 'x') }}" class="flex items-center gap-1 rounded-md px-1.5 py-1.5 sm:gap-1.5 sm:px-2 text-sm font-medium transition {{ $dark ? 'text-white/80 hover:bg-white/10 hover:text-white' : 'text-[#595959] hover:bg-black/[.04]' }}" aria-label="{{ __('Bahasa') }}">
        <x-heroicon-o-language class="size-[18px]"/> <span class="uppercase">{{ $cur }}</span> <x-heroicon-m-chevron-down class="hidden size-3.5 opacity-60 sm:block"/>
    </button>
    <div id="menu-lang-{{ $attributes->get('id', 'x') }}" data-dropdown-menu class="dropdown hidden min-w-44 {{ $up ? 'bottom-full mb-2 mt-0' : '' }}">
        @foreach (\App\Http\Middleware\SetLocale::SUPPORTED as $code => $label)
            <a href="{{ route('locale', $code) }}" class="dropdown-item justify-between {{ $cur === $code ? 'font-semibold text-primary-500' : '' }}">
                <span class="flex items-center gap-2"><span class="w-6 text-xs font-bold uppercase text-muted">{{ $code }}</span> {{ $label }}</span>
                @if ($cur === $code)<x-heroicon-m-check class="size-4"/>@endif
            </a>
        @endforeach
    </div>
</div>
