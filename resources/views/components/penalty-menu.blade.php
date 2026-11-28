@props([
    'resultId',
    'penalties', // type => label
])

<x-filament::dropdown placement="bottom-start" width="xs" :teleport="true">
    <x-slot name="trigger">
        <button type="button" class="penalty-btn inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium">
            Penalty <span aria-hidden="true">&#9662;</span>
        </button>
    </x-slot>

    <x-filament::dropdown.list>
        @foreach ($penalties as $type => $label)
            <x-filament::dropdown.list.item
                wire:click="openPenaltyModal({{ $resultId }}, '{{ $type }}')"
                x-on:click="close()"
                class="{{ in_array($type, ['dq', 'forfeit']) ? 'penalty-item-severe' : 'penalty-item-warn' }}">
                {{ $label }}
            </x-filament::dropdown.list.item>
        @endforeach
    </x-filament::dropdown.list>
</x-filament::dropdown>
