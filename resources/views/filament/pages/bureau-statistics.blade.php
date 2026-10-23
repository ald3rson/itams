<x-filament-panels::page>
    <form wire:submit="search">
        {{ $this->form }}
    </form>
    
    @if($this->isSubmitted)
        {{ $this->table }}
    @endif
</x-filament-panels::page>