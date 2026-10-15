<x-filament-widgets::widget>
    <div class="grid gap-6 md:grid-cols-2">
        <x-filament::section heading="Acesso rápido">
            <ul class="space-y-2">
                @foreach ($modules as $module)
                    <li>
                        <a class="text-primary-600 underline" href="{{ $module['resource']::getUrl('index') }}">{{ $module['label'] }}</a>
                        @if (auth()->user()->canEditData())
                            · <a class="text-primary-600 underline" href="{{ $module['resource']::getUrl('create') }}">Novo registro</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>

        <x-filament::section heading="Em preenchimento">
            <ul class="space-y-2">
                @foreach ($drafts as $label => $count)
                    <li>{{ $label }}: {{ $count }}</li>
                @endforeach
            </ul>
        </x-filament::section>

        <x-filament::section heading="Alterações recentes">
            <ul class="space-y-2">
                @forelse ($recent as $item)
                    <li><a class="text-primary-600 underline" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        <span class="text-gray-500">· {{ $item['date']->format('d/m/Y H:i') }}</span></li>
                @empty
                    <li>Nenhum registro histórico cadastrado.</li>
                @endforelse
            </ul>
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
