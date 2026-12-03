{{-- Lonceng notifikasi di header --}}
@php($inbox = \App\Support\Inbox::for(auth()->user()))
@php($todo = $inbox->group('todo'))
@php($unread = $inbox->group('unread'))
@php($tones = ['error' => 'bg-error-bg text-error', 'warning' => 'bg-warning-bg text-[#d48806]', 'primary' => 'bg-primary-50 text-primary-500'])
<div class="relative" data-notif data-count-url="{{ route('notifications.count') }}">
    <button type="button" data-dropdown="menu-notif" class="relative grid size-9 cursor-pointer place-items-center rounded-md text-[#595959] transition hover:bg-black/[.04]" aria-label="{{ __('Notifikasi') }}"
        @tour('Notifikasi', 'Tugas & ujian yang belum dikerjakan, serta materi dan diskusi yang belum kamu baca. Angka merah menunjukkan jumlahnya.', 94)>
        <x-heroicon-o-bell class="size-5"/>
        <span data-notif-badge class="absolute -top-0.5 -right-0.5 min-w-[18px] rounded-full bg-error px-1 text-center text-[10px] leading-[18px] font-semibold text-white ring-2 ring-white {{ $inbox->count() ? '' : 'hidden' }}">{{ $inbox->count() > 99 ? '99+' : $inbox->count() }}</span>
    </button>
    <div id="menu-notif" data-dropdown-menu class="dropdown hidden w-[380px] max-w-[calc(100vw-1.5rem)] p-0 max-sm:fixed max-sm:inset-x-3 max-sm:top-[64px] max-sm:w-auto">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <div class="font-semibold">{{ __('Notifikasi') }} @if($inbox->count())<span class="chip chip-error ml-1">{{ $inbox->count() }}</span>@endif</div>
            @if ($unread->isNotEmpty())
                <form method="post" action="{{ route('notifications.readAll') }}">@csrf<button class="link text-xs">{{ __('Tandai semua dibaca') }}</button></form>
            @endif
        </div>
        <div class="max-h-[min(70vh,520px)] overflow-y-auto">
            @if ($inbox->count() === 0)
                <div class="px-6 py-10 text-center">
                    <div class="mx-auto mb-3 grid size-12 place-items-center rounded-full bg-success-bg text-success"><x-heroicon-o-check-badge class="size-6"/></div>
                    <div class="font-medium">{{ __('Semua beres!') }}</div>
                    <p class="mt-1 text-sm text-muted">{{ __('Tidak ada tugas, ujian, atau pesan baru.') }}</p>
                </div>
            @endif
            @foreach ([[__('Perlu dikerjakan'), $todo], [__('Belum dibaca'), $unread]] as [$label, $list])
                @continue($list->isEmpty())
                <div class="sticky top-0 z-[1] bg-[#fafafa] px-4 py-1.5 text-[11px] font-semibold tracking-wide text-muted uppercase">{{ $label }} · {{ $list->count() }}</div>
                @foreach ($list->take(30) as $n)
                    <a href="{{ $n['url'] }}" class="flex gap-3 border-b border-line px-4 py-3 last:border-0 hover:bg-[#fafafa]">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $tones[$n['tone']] }}"><x-dynamic-component :component="'heroicon-o-'.$n['icon']" class="size-[18px]"/></span>
                        <span class="min-w-0 flex-1">
                            <span class="line-clamp-2 text-sm leading-snug font-medium">{{ $n['title'] }}</span>
                            <span class="mt-0.5 block truncate text-xs text-muted">{{ $n['classroom'] }} · {{ $n['sub'] }}</span>
                        </span>
                        @if ($n['group'] === 'unread' || ($n['new'] ?? false))<span class="mt-1.5 size-2 shrink-0 rounded-full bg-primary-500"></span>@endif
                    </a>
                @endforeach
            @endforeach
        </div>
    </div>
</div>
