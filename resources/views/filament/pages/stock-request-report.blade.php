<x-filament-panels::page>
    <form wire:submit="search">
        {{ $this->form }}
    </form>

    @if($isSubmitted)
        <div class="mt-6">
            {{ $this->table }}
        </div>
    @endif
</x-filament-panels::page>