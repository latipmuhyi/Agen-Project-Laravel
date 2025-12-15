<x-filament::widget>
    <x-filament::card class="overflow-x-auto">
        <div class="flex gap-3 min-w-max">
            @foreach ($this->getStats() as $stat)
                <div class="flex-1 w-[150px] text-black text-xs bg-blue-600 rounded-xl p-3 shadow">
                    <div class="font-semibold uppercase tracking-wide text-[10px]">
                        {{ $stat->getLabel() }}
                    </div>
                    <div class="text-sm font-bold mt-1">
                        {{ $stat->getValue() }}
                    </div>
                    @if ($stat->getDescription())
                        <div class="text-[10px] mt-1 opacity-80">
                            {{ $stat->getDescription() }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </x-filament::card>
</x-filament::widget>
