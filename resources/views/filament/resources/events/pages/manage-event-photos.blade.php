<x-filament-panels::page>
    <div wire:poll.5s>
        @php
            $progress = \Illuminate\Support\Facades\Cache::get('event_' . $this->record->id . '_progress');
            
            // Tự động ẩn nếu đã hoàn tất hoặc lỗi khi tải lại trang
            if ($progress && isset($progress['percent']) && ($progress['percent'] == 100 || $progress['percent'] < 0)) {
                \Illuminate\Support\Facades\Cache::forget('event_' . $this->record->id . '_progress');
                $progress = null;
            }
        @endphp

        @if($progress)
            <x-filament::section class="mb-6">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-lg font-medium">Tiến trình phân tích AI</h3>
                    @if(isset($progress['percent']) && $progress['percent'] >= 0 && $progress['percent'] < 100)
                        <x-filament::badge color="warning">Đang chạy</x-filament::badge>
                    @elseif(isset($progress['percent']) && $progress['percent'] == 100)
                        <x-filament::badge color="success">Hoàn tất</x-filament::badge>
                    @elseif(isset($progress['percent']) && $progress['percent'] < 0)
                        <x-filament::badge color="danger">Lỗi</x-filament::badge>
                    @endif
                </div>

                <div class="text-sm text-gray-500 mb-4">
                    {{ $progress['status'] ?? 'Đang khởi tạo...' }}
                </div>

                @if(isset($progress['percent']) && $progress['percent'] >= 0)
                    <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700">
                        <div class="bg-primary-600 h-2.5 rounded-full transition-all duration-500" style="width: {{ $progress['percent'] }}%"></div>
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>

    {{ $this->table }}
</x-filament-panels::page>
