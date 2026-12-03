@props(['label' => true])
<button type="button" data-tour-start
    data-tour-prev="{{ __('Sebelumnya') }}" data-tour-next="{{ __('Lanjut') }}" data-tour-done="{{ __('Oke, mengerti') }}"
    data-tour-close="{{ __('Tutup') }}" data-tour-count="{{ __('Langkah :n dari :total') }}"
    title="{{ __('Bantuan: tur fitur halaman ini (tekan ?)') }}" aria-label="{{ __('Bantuan') }}"
    {{ $attributes->merge(['class' => 'inline-flex h-9 min-w-9 cursor-pointer items-center justify-center gap-1.5 rounded-md px-2 text-[#595959] transition hover:bg-black/[.04]']) }}>
    <x-heroicon-o-question-mark-circle class="size-5"/>@if ($label)<span class="hidden text-sm font-medium xl:inline">{{ __('Bantuan') }}</span>@endif
</button>
