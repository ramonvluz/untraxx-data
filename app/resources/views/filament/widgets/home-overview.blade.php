<x-filament-widgets::widget>
    <div class="untraxx-home-grid">
        <x-filament::section heading="Acesso rápido">
            <ul class="untraxx-home-list">
                @foreach ($modules as $module)
                    <li>
                        <x-filament::link :href="$module['resource']::getUrl('index')">{{ $module['label'] }}</x-filament::link>
                        @if (auth()->user()->canEditData())
                            · <x-filament::link :href="$module['resource']::getUrl('create')">{{ $module['create'] }}</x-filament::link>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>

        <x-filament::section heading="Em preenchimento">
            <p class="untraxx-home-description">Estado informado pela equipe; não indica automaticamente campos faltantes.</p>
            <ul class="untraxx-home-counts">
                @foreach ($drafts as $item)
                    <li><x-filament::link :href="$item['url']">{{ $item['label'] }}: {{ $item['count'] }}</x-filament::link></li>
                @endforeach
            </ul>
            <ul class="untraxx-home-list">
                @forelse ($pending as $item)
                    <li><x-filament::link :href="$item['url']">{{ $item['label'] }}</x-filament::link></li>
                @empty
                    <li>Nenhum registro em preenchimento.</li>
                @endforelse
            </ul>
        </x-filament::section>

        <div class="untraxx-home-recent">
            <x-filament::section heading="Alterações recentes" :description="'Horários em '.config('app.display_timezone')">
                <ul class="untraxx-home-list">
                    @forelse ($recent as $item)
                        <li>
                            <x-filament::link :href="$item['url']">{{ $item['label'] }}</x-filament::link>
                            <time class="untraxx-home-description" datetime="{{ $item['date']->toIso8601String() }}">· {{ $item['date']->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }}</time>
                        </li>
                    @empty
                        <li>Nenhum registro cadastrado.</li>
                    @endforelse
                </ul>
            </x-filament::section>
        </div>
    </div>
</x-filament-widgets::widget>
