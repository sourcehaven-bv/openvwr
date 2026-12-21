@php
    $statePath = $getStatePath();
    $columns = $getTableColumns();
    $records = $getLinkedRecords();
    $disabled = $isDisabled();
@endphp

<div class="fi-relation-table space-y-3" data-relation="{{ $statePath }}">
    {{-- Use Filament's own select and field wrapper, including inline creation and validation. --}}
    {!! $field->toEmbeddedHtml() !!}

    {{-- Linked records, rendered as a compact table with a per-row remove button. --}}
    @if ($records->isNotEmpty())
        <div class="overflow-x-auto rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/10">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr>
                        @foreach ($columns as $column)
                            <th class="px-3 py-2 text-start text-sm font-semibold text-gray-950 dark:text-white">
                                {{ $column['label'] }}
                            </th>
                        @endforeach
                        @unless ($disabled)
                            <th class="w-10 px-3 py-2"></th>
                        @endunless
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                    @foreach ($records as $record)
                        <tr wire:key="{{ $statePath }}.row.{{ $record->getKey() }}">
                            @foreach ($columns as $column)
                                @php
                                    $value = $column['get']($record);
                                    $href = isset($column['href']) ? $column['href']($record) : null;
                                    $download = isset($column['download']) ? $column['download']($record) : null;
                                @endphp
                                <td class="px-3 py-2 text-sm text-gray-950 dark:text-white">
                                    @if (filled($value) && filled($href))
                                        <a
                                            href="{{ $href }}"
                                            class="fi-link text-primary-600 hover:underline dark:text-primary-400"
                                        >{{ $value }}</a>
                                    @else
                                        {{ $value }}
                                    @endif
                                    @if (filled($download))
                                        <a
                                            href="{{ $download }}"
                                            download
                                            title="{{ __('general.download') }}"
                                            class="ms-1 inline-flex rounded-md p-1 align-middle text-gray-400 transition hover:bg-gray-50 hover:text-primary-600 dark:hover:bg-white/5 dark:hover:text-primary-400"
                                        >
                                            <x-heroicon-m-arrow-down-tray class="h-4 w-4" />
                                            <span class="sr-only">{{ __('general.download') }}</span>
                                        </a>
                                    @endif
                                </td>
                            @endforeach
                            @unless ($disabled)
                                <td class="px-3 py-2 text-end">
                                    <button
                                        type="button"
                                        title="{{ __('general.delete') }}"
                                        wire:click="mountAction(@js(\App\Filament\Forms\Components\RelationTable::REMOVE_ACTION), { id: @js((string) $record->getKey()) }, { schemaComponent: @js($getKey()) })"
                                        wire:loading.attr="disabled"
                                        class="rounded-md p-1 text-gray-400 transition hover:bg-gray-50 hover:text-danger-600 dark:hover:bg-white/5 dark:hover:text-danger-400"
                                    >
                                        <x-heroicon-m-x-mark class="h-5 w-5" />
                                        <span class="sr-only">{{ __('general.delete') }}</span>
                                    </button>
                                </td>
                            @endunless
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
