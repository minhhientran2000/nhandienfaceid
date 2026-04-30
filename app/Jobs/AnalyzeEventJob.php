<?php

namespace App\Jobs;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class AnalyzeEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $event;

    /**
     * Create a new job instance.
     */
    public function __construct(Event $event)
    {
        $this->event = $event;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $event = $this->event;
        $eventId = $event->id;
        
        // Cập nhật trạng thái bắt đầu
        Cache::put("event_{$eventId}_progress", [
            'status' => 'Đang khởi động AI...',
            'percent' => 5,
        ], 3600);

        try {
            $pythonPath = env('PYTHON_PATH', 'python');
            $scriptPath = base_path('python_ai/recognize_faces.py');
            
            // Đường dẫn đến thư mục ảnh của sự kiện này
            // Laravel lưu trong storage/app/public/events/{event_id}
            $eventDir = storage_path("app/public/events/{$eventId}");
            
            if (!is_dir($eventDir)) {
                Cache::put("event_{$eventId}_progress", [
                    'status' => 'Lỗi: Không tìm thấy thư mục ảnh!',
                    'percent' => 0,
                ], 3600);
                return;
            }

            // Chỉ lấy những ảnh chưa được phân tích
            $unanalyzedPhotos = $event->eventPhotos()
                ->where('is_analyzed', false)
                ->get()
                ->map(fn($p) => basename($p->path))
                ->toArray();

            if (empty($unanalyzedPhotos)) {
                Log::info("No unanalyzed photos for Event ID: {$eventId}");
                Cache::put("event_{$eventId}_progress", [
                    'status' => 'Tất cả ảnh đã được phân tích trước đó!',
                    'percent' => 100,
                ], 3600);
                return;
            }

            Log::info("Starting AI Analysis for Event ID: {$eventId}. Processing " . count($unanalyzedPhotos) . " new photos.");

            // Chuẩn bị danh sách file cho Python
            $photosArg = implode(' ', array_map(fn($f) => "\"{$f}\"", $unanalyzedPhotos));

            // Chạy lệnh Python
            $command = "{$pythonPath} \"{$scriptPath}\" --event-dir \"{$eventDir}\" --event-name \"{$event->name}\" --event-id \"{$eventId}\" --photos {$photosArg}";
            
            Cache::put("event_{$eventId}_progress", [
                'status' => 'Đang nhận diện khuôn mặt...',
                'percent' => 20,
            ], 3600);

            $result = Process::timeout(3600)->run($command);

            if ($result->successful()) {
                Log::info("AI Analysis completed for Event ID: {$eventId}");
                Cache::put("event_{$eventId}_progress", [
                    'status' => 'Hoàn tất phân tích!',
                    'percent' => 100,
                ], 3600);
            } else {
                Log::error("AI Analysis failed for Event ID: {$eventId}. Error: " . $result->errorOutput());
                Cache::put("event_{$eventId}_progress", [
                    'status' => 'Lỗi trong quá trình chạy AI!',
                    'percent' => 0,
                ], 3600);
            }

        } catch (\Exception $e) {
            Log::error("AnalyzeEventJob Error: " . $e->getMessage());
            Cache::put("event_{$eventId}_progress", [
                'status' => 'Lỗi hệ thống: ' . $e->getMessage(),
                'percent' => 0,
            ], 3600);
        }
    }
}
