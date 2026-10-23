<x-filament-panels::page>
    <form wire:submit="search">
        {{ $this->form }}
    </form>
    {{ $this->table }}
</x-filament-panels::page>