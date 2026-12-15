@props([
    'tabs' => [], // array of ['id' => 'tab1', 'label' => 'Tab 1', 'badge' => null]
    'aktifBawaan' => null,
    'simpanKey' => null,
])

@php
    $defaultTab = $aktifBawaan ?? ($tabs[0]['id'] ?? '');
    $tabIds = collect($tabs)->pluck('id')->values()->all();
@endphp

<div
    @if($simpanKey)
        x-data="{
            tabAktif: @js($defaultTab),
            storageKey: @js('frs_tab_' . $simpanKey),
            validTabs: @js($tabIds),
            init() {
                try {
                    const tersimpan = window.sessionStorage.getItem(this.storageKey);
                    if (tersimpan && this.validTabs.includes(tersimpan)) {
                        this.tabAktif = tersimpan;
                    }
                } catch (_) {}
            },
            pilihTab(id) {
                this.tabAktif = id;
                try {
                    window.sessionStorage.setItem(this.storageKey, id);
                } catch (_) {}
            }
        }"
    @else
        x-data="{
            tabAktif: @js($defaultTab),
            pilihTab(id) {
                this.tabAktif = id;
            }
        }"
    @endif
    class="w-full"
>
    <!-- Header Tab Nav -->
    <div class="border-b border-[#C9C5BE]">
        <nav class="-mb-px flex space-x-6 overflow-x-auto scrollbar-none" aria-label="Tabs" role="tablist">
            @foreach($tabs as $t)
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tabAktif === '{{ $t['id'] }}'"
                    @click="pilihTab('{{ $t['id'] }}')"
                    :class="tabAktif === '{{ $t['id'] }}' 
                        ? 'border-[#BB080B] text-[#BB080B] font-semibold' 
                        : 'border-transparent text-neutral-600 hover:text-[#191919] hover:border-[#C9C5BE] font-medium'"
                    class="whitespace-nowrap py-3 px-1 border-b-2 text-sm transition-all duration-150 flex items-center gap-2 outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-t-sm"
                >
                    <span>{{ $t['label'] }}</span>
                    @if(isset($t['badge']) && $t['badge'] !== null)
                        <span 
                            :class="tabAktif === '{{ $t['id'] }}' ? 'bg-[#FDE8E8] text-[#BB080B]' : 'bg-[#E8E5DF] text-[#191919]'"
                            class="px-2 py-0.5 text-xs font-semibold rounded-full tabular-nums"
                        >
                            {{ $t['badge'] }}
                        </span>
                    @endif
                </button>
            @endforeach
        </nav>
    </div>

    <!-- Konten Tab Slot -->
    <div class="mt-4">
        {{ $slot }}
    </div>
</div>
