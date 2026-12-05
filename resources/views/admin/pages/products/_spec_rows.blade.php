@php
    $rows = old('spec_rows');
    if ($rows === null) {
        $rows = $product->spec_rows ?? [];
    }
    $rows = is_array($rows) ? array_values($rows) : [];
    if (empty($rows)) {
        $rows = [['label' => '', 'value' => '']];
    }
@endphp
<section class="bg-surface-container-lowest border border-outline-variant rounded p-stack-lg ambient-shadow" id="spec-rows-card">
    <h3 class="font-title-lg text-title-lg text-on-surface mb-stack-md border-b border-outline-variant pb-2">{{ __('Product attributes') }}</h3>
    <p class="text-xs text-on-surface-variant font-body-md mb-3">
        {{ __('Rows added here print under the product name in every quotation and in the PDF, Word and PowerPoint files. Example:') }}
        <span dir="rtl">الخامة</span> = <span dir="rtl">خشب MDF</span>.
    </p>
    <div id="spec-rows" class="space-y-2">
        @foreach ($rows as $row)
            <div class="spec-row grid grid-cols-1 sm:grid-cols-[1fr_1.4fr_auto] gap-2 items-center">
                <input name="spec_rows[{{ $loop->index }}][label]" maxlength="100" value="{{ $row['label'] ?? '' }}" placeholder="{{ __('Label, e.g. الخامة') }}" class="w-full rounded border border-outline-variant bg-surface px-3 py-2 text-sm" dir="rtl" />
                <input name="spec_rows[{{ $loop->index }}][value]" maxlength="255" value="{{ $row['value'] ?? '' }}" placeholder="{{ __('Value, e.g. خشب MDF مع قشرة') }}" class="w-full rounded border border-outline-variant bg-surface px-3 py-2 text-sm" dir="rtl" />
                <button type="button" class="spec-row-remove inline-flex items-center justify-center rounded bg-error-container/20 text-error h-9 w-9 hover:bg-error-container/40" title="{{ __('Remove') }}"><span class="material-symbols-outlined text-base">close</span></button>
            </div>
        @endforeach
    </div>
    <button type="button" id="spec-row-add" class="mt-3 inline-flex items-center gap-1 rounded border border-outline-variant px-3 py-1.5 text-xs font-semibold text-primary hover:bg-surface-container-low"><span class="material-symbols-outlined text-base">add</span>{{ __('Add attribute') }}</button>
    @error('spec_rows.*.label')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
</section>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const list = document.getElementById('spec-rows');
        const add = document.getElementById('spec-row-add');
        if (!list || !add) return;

        const renumber = () => {
            list.querySelectorAll('.spec-row').forEach((row, index) => {
                row.querySelectorAll('input').forEach((input) => {
                    input.name = input.name.replace(/spec_rows\[\d+\]/, `spec_rows[${index}]`);
                });
            });
        };

        add.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'spec-row grid grid-cols-1 sm:grid-cols-[1fr_1.4fr_auto] gap-2 items-center';
            row.innerHTML = `
                <input name="spec_rows[0][label]" maxlength="100" placeholder="{{ __('Label, e.g. الخامة') }}" class="w-full rounded border border-outline-variant bg-surface px-3 py-2 text-sm" dir="rtl" />
                <input name="spec_rows[0][value]" maxlength="255" placeholder="{{ __('Value, e.g. خشب MDF مع قشرة') }}" class="w-full rounded border border-outline-variant bg-surface px-3 py-2 text-sm" dir="rtl" />
                <button type="button" class="spec-row-remove inline-flex items-center justify-center rounded bg-error-container/20 text-error h-9 w-9 hover:bg-error-container/40"><span class="material-symbols-outlined text-base">close</span></button>`;
            list.appendChild(row);
            renumber();
            row.querySelector('input').focus();
        });

        list.addEventListener('click', (event) => {
            const button = event.target.closest('.spec-row-remove');
            if (!button) return;
            const rows = list.querySelectorAll('.spec-row');
            if (rows.length === 1) {
                rows[0].querySelectorAll('input').forEach((input) => { input.value = ''; });
                return;
            }
            button.closest('.spec-row').remove();
            renumber();
        });
    });
</script>
