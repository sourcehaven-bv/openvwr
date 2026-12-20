<x-filament-panels::page>
    {{ __('import.help') }}
    <form class="fi-form grid gap-y-6" wire:submit="submit">
        {{ $this->form }}
        <div>
            <x-filament::button type="submit" size="sm">
                Import
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
