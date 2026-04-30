<?php

namespace App\Jobs;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class TrainAiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $member;

    /**
     * Create a new job instance.
     */
    public function __construct($member = null)
    {
        $this->member = $member;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $label = $this->member ? "thành viên {$this->member->name}" : "toàn bộ hệ thống";
        $aiServiceUrl = config('services.ai_service.url', 'http://localhost:8001');
        
        Cache::put('ai_training_progress', [
            'status' => "Đang chuẩn bị dữ liệu cho {$label}...",
            'percent' => 10,
            'is_training' => true,
        ], 3600);
        
        try {
            $members = $this->member ? [$this->member] : Member::where('is_trained', false)->get();
            $total = count($members);
            
            if ($total == 0) {
                Cache::put('ai_training_progress', [
                    'status' => "Hệ thống đã sẵn sàng, không cần huấn luyện thêm.",
                    'percent' => 100,
                    'is_training' => false,
                ], 3600);
                return;
            }

            Log::info("Starting AI Training for {$label}. Total members: {$total}");

            foreach ($members as $index => $member) {
                $currentPercent = 10 + round(($index / $total) * 80);
                Cache::put('ai_training_progress', [
                    'status' => "Đang học khuôn mặt: {$member->name} ({$member->code})...",
                    'percent' => $currentPercent,
                    'is_training' => true,
                ], 3600);

                // Get sample photo path
                // We'll take the first photo from memberPhotos if sample_photo_path is not enough
                $photo = $member->memberPhotos()->first();
                if (!$photo) {
                    Log::warning("Member {$member->name} has no sample photos. Skipping.");
                    continue;
                }

                $photoPath = storage_path('app/public/' . $photo->photo_path);
                if (!file_exists($photoPath)) {
                    Log::error("Photo file not found: {$photoPath}");
                    continue;
                }

                // Send to AI Service
                $response = Http::timeout(60)->attach(
                    'file', file_get_contents($photoPath), basename($photoPath)
                )->post("{$aiServiceUrl}/enroll");

                if ($response->successful()) {
                    $data = $response->json();
                    $member->update([
                        'face_vector' => $data['embedding'],
                        'is_trained' => true
                    ]);
                    Log::info("Successfully enrolled member: {$member->name}");
                } else {
                    Log::error("Failed to enroll member {$member->name}: " . $response->body());
                }
            }

            Cache::put('ai_training_progress', [
                'status' => "Hoàn tất huấn luyện cho {$label}!",
                'percent' => 100,
                'is_training' => false,
            ], 3600);

        } catch (\Exception $e) {
            Log::error("TrainAiJob Error: " . $e->getMessage());
            Cache::put('ai_training_progress', [
                'status' => "Lỗi hệ thống: " . $e->getMessage(),
                'percent' => 0,
                'is_training' => false,
            ], 3600);
        }
    }
}
