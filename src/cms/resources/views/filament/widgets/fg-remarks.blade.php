<x-filament-widgets::widget>
    <x-filament::section>
        <form novalidate wire:submit="submit">
            {{ $this->form }}

            <x-filament::button type="submit" class="mt-3">
                {{ __('general.save') }}
            </x-filament::button>
        </form>
    </x-filament::section>
</x-filament-widgets::widget>
