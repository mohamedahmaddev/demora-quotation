<tr class="border-b border-outline-variant/50 hover:bg-surface-container-low/50 transition-colors {{ $depth > 0 ? 'bg-surface-container-low/30' : '' }}">
    <td class="py-3.5 px-4">
        <div class="flex items-center gap-3" style="padding-inline-start: {{ $depth * 1.75 }}rem">
            @if ($depth > 0)
                <span class="material-symbols-outlined text-outline-variant text-base">subdirectory_arrow_right</span>
            @endif
            @if ($row->image)
                <img src="{{ asset('storage/' . $row->image) }}" alt="{{ $row->name }}" class="w-10 h-10 rounded object-cover bg-surface-container" />
            @else
                <div class="w-10 h-10 rounded bg-surface-container flex items-center justify-center text-outline-variant"><span class="material-symbols-outlined">{{ $depth > 0 ? 'label' : 'category' }}</span></div>
            @endif
            <div>
                <a href="{{ route('admin.categories.show', $row) }}" class="font-medium text-on-surface hover:text-primary">{{ $row->name }}</a>
                @if ($row->name_en)
                    <span class="text-xs text-on-surface-variant ms-1" dir="ltr">/ {{ $row->name_en }}</span>
                @endif
                @if ($depth === 0 && $row->children->count())
                    <span class="ms-2 inline-flex items-center rounded-full bg-primary-container/10 px-2 py-0.5 text-[11px] font-semibold text-primary">{{ $row->children->count() }} {{ __('sub') }}</span>
                @endif
                @if ($row->description)
                    <div class="text-xs text-on-surface-variant line-clamp-1 max-w-xs">{{ $row->description }}</div>
                @endif
            </div>
        </div>
    </td>
    <td class="hidden md:table-cell py-3.5 px-4 font-mono text-xs text-on-surface-variant whitespace-nowrap max-w-[160px] truncate" dir="ltr" title="{{ $row->slug }}">{{ $row->slug }}</td>
    <td class="py-3.5 px-4 text-on-surface">{{ $row->products_count }}</td>
    <td class="py-3.5 px-4">
        @if ($row->status)
            <span class="inline-flex items-center gap-1 text-xs font-semibold text-tertiary-container"><span class="w-2 h-2 rounded-full bg-tertiary-container"></span>{{ __("Active") }}</span>
        @else
            <span class="inline-flex items-center gap-1 text-xs font-semibold text-outline"><span class="w-2 h-2 rounded-full bg-outline"></span>{{ __("Hidden") }}</span>
        @endif
    </td>
    <td class="py-3.5 px-4">
        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('admin.categories.edit', $row) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-surface-container-low text-primary text-xs font-semibold hover:bg-surface-container"><span class="material-symbols-outlined text-sm">edit</span>{{ __("Edit") }}</a>
            <form method="POST" action="{{ route('admin.categories.destroy', $row) }}" onsubmit="return confirm('{{ __('Delete') }} {{ $row->name }}?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-error-container/20 text-error text-xs font-semibold hover:bg-error-container/40"><span class="material-symbols-outlined text-sm">delete</span>{{ __("Delete") }}</button>
            </form>
        </div>
    </td>
</tr>
