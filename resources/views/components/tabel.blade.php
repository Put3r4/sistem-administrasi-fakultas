@props([
    'kolom' => [], // array of ['key' => '...', 'label' => '...', 'sortable' => true]
])

<div class="w-full overflow-hidden rounded-2xl border border-[#C9C5BE] bg-white shadow-xs">
    <div class="overflow-x-auto custom-scrollbar" x-data="{ sortCol: '', sortAsc: true, setSort(col) { if (this.sortCol === col) { this.sortAsc = !this.sortAsc; } else { this.sortCol = col; this.sortAsc = true; } } }">
        <table {{ $attributes->merge(['class' => 'w-full text-left text-sm text-[#191919] border-collapse [&_th:first-child]:sticky [&_th:first-child]:left-0 [&_th:first-child]:bg-[#E8E5DF] [&_th:first-child]:z-10 [&_td:first-child]:sticky [&_td:first-child]:left-0 [&_td:first-child]:bg-white [&_td:first-child]:z-[1]']) }}>
            @if(isset($header) || count($kolom) > 0)
                <thead class="bg-[#E8E5DF] text-xs font-bold text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE]">
                    @if(isset($header))
                        {{ $header }}
                    @else
                        <tr>
                            @foreach($kolom as $col)
                                <th scope="col" class="px-5 py-3.5 {{ ($col['sortable'] ?? false) ? 'cursor-pointer hover:bg-[#C9C5BE]/40 select-none' : '' }}" @if($col['sortable'] ?? false) @click="setSort('{{ $col['key'] }}')" @endif>
                                    <div class="flex items-center gap-1.5">
                                        <span>{{ $col['label'] }}</span>
                                        @if($col['sortable'] ?? false)
                                            <span class="text-[#66625C] inline-flex flex-col text-[10px]">
                                                <svg class="w-3.5 h-3.5 text-[#8C877D]" :class="{ 'text-[#BB080B] font-bold': sortCol === '{{ $col['key'] }}' }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    @endif
                </thead>
            @endif

            <tbody class="divide-y divide-[#C9C5BE]/50 [&_tr:nth-child(even)]:bg-[#F0EDE8]/40 hover:[&_tr]:bg-[#E8E5DF]/60 transition-colors">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if(isset($paginasi))
        <div class="px-5 py-3 bg-[#E8E5DF]/40 border-t border-[#C9C5BE]">
            {{ $paginasi }}
        </div>
    @endif
</div>
