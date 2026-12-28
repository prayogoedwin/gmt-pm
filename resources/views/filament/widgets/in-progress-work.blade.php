<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Sedang dikerjakan
        </x-slot>
        <x-slot name="description">
            {{ $seesTeam ? 'Task To Do dan In Progress setiap orang, beserta project-nya.' : 'Task To Do dan In Progress milik Anda.' }}
        </x-slot>

        @if ($people === [])
            <p class="text-sm text-gray-500">Belum ada task To Do atau In Progress.</p>
        @else
            <div class="divide-y divide-gray-100 dark:divide-white/10">
                @foreach ($people as $person)
                    <div class="py-3 first:pt-0 last:pb-0">
                        <div class="font-medium text-gray-950 dark:text-white">{{ $person['user_name'] }}</div>
                        @if ($person['tasks'] === [])
                            <p class="mt-1 text-sm text-gray-500">Tidak ada task To Do atau In Progress.</p>
                        @else
                            <ul class="mt-2 space-y-1">
                                @foreach ($person['tasks'] as $task)
                                    <li class="text-sm text-gray-700 dark:text-gray-200">
                                        <span class="font-medium">{{ $task['name'] }}</span>
                                        <span class="text-gray-500">· {{ $task['project'] ?? 'Tanpa project' }}</span>
                                        @if (! empty($task['status']))
                                            <span class="text-gray-500">· {{ $task['status'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
