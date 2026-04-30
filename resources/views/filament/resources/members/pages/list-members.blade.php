<x-filament-panels::page>
    <div wire:poll.2s>
        @php
            $progress = \Illuminate\Support\Facades\Cache::get('ai_training_progress');
            
            // Auto hide if done or error after some time (using a simple logic for now)
            if ($progress && isset($progress['percent']) && ($progress['percent'] == 100)) {
                // We'll clear it after showing 100% for one poll cycle
                if (!isset($progress['completed_at'])) {
                    $progress['completed_at'] = time();
                    \Illuminate\Support\Facades\Cache::put('ai_training_progress', $progress, 3600);
                } elseif (time() - $progress['completed_at'] > 4) {
                    \Illuminate\Support\Facades\Cache::forget('ai_training_progress');
                    $progress = null;
                }
            }
        @endphp

        @if($progress && ($progress['is_training'] ?? false))
            <x-filament::section class="mb-6">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-lg font-medium">Tiến trình Huấn luyện AI</h3>
                    <x-filament::badge color="success" class="animate-pulse">Đang nạp dữ liệu</x-filament::badge>
                </div>

                <div class="text-sm text-gray-500 mb-4">
                    {{ $progress['status'] ?? 'Đang khởi tạo...' }}
                </div>

                @if(isset($progress['percent']) && $progress['percent'] >= 0)
                    <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700 overflow-hidden">
                        <div class="bg-success-600 h-2.5 rounded-full transition-all duration-700" style="width: {{ $progress['percent'] }}%"></div>
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>

    {{ $this->table }}
</x-filament-panels::page>
