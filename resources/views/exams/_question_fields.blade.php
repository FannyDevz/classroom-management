@php($q = $q ?? null)
@php($uid = $q?->id ?? 'new')
<div class="space-y-4" data-qform>
    <div class="flex flex-wrap items-end gap-3">
        <div>
            <label class="label">{{ __('Tipe') }}</label>
            <select name="type" class="input w-auto" onchange="this.closest('[data-qform]').querySelector('[data-pg]').hidden = this.value !== 'pg'">
                <option value="pg" @selected(($q?->type ?? 'pg') === 'pg')>{{ __('Pilihan ganda') }}</option>
                <option value="essay" @selected($q?->type === 'essay')>{{ __('Esai') }}</option>
            </select>
        </div>
        <div><label class="label">{{ __('Poin') }}</label><input name="points" type="number" min="0" value="{{ $q?->points ?? 1 }}" class="input w-24"></div>
    </div>
    <div><label class="label">{{ __('Pertanyaan') }}</label><textarea name="text" rows="3" required class="input" placeholder="{{ __('Tulis pertanyaan…') }}">{{ $q?->text }}</textarea></div>
    <div data-pg class="space-y-2" @if(($q?->type ?? 'pg') !== 'pg') hidden @endif>
        <div class="label">{{ __('Pilihan jawaban') }} <span class="font-normal text-muted">— {{ __('klik bulatan untuk kunci jawaban, opsi kosong diabaikan') }}</span></div>
        @for ($i = 0; $i < max(5, count($q?->options ?? [])); $i++)
            <label class="flex items-center gap-3 rounded-md border border-transparent px-2 py-1 has-checked:border-[#b7eb8f] has-checked:bg-success-bg">
                <input type="radio" name="correct_option" value="{{ $i }}" class="size-4 accent-[#52c41a]" @checked($q && $q->correct_option === $i)>
                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#f5f5f5] text-xs font-semibold text-[#595959]">{{ chr(65 + $i) }}</span>
                <input name="options[{{ $i }}]" value="{{ $q?->options[$i] ?? '' }}" class="input" placeholder="{{ __('Opsi :x', ['x' => chr(65 + $i)]) }}">
            </label>
        @endfor
    </div>
</div>
