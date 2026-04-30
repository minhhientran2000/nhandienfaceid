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

use App\Models\Member;
use App\Models\PhotoTag;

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
        $aiServiceUrl = config('services.ai_service.url', 'http://localhost:8001');
        
        Cache::put("event_{$eventId}_progress", [
            'status' => 'Đang chuẩn bị dữ liệu AI...',
            'percent' => 5,
        ], 3600);

        try {
            // 1. Get all known faces with vectors
            $knownFaces = Member::whereNotNull('face_vector')
                ->where('is_trained', true)
                ->get()
                ->pluck('face_vector', 'code')
                ->toArray();

            if (empty($knownFaces)) {
                Log::warning("No trained members with face vectors found.");
                Cache::put("event_{$eventId}_progress", [
                    'status' => 'Lỗi: Chưa có thành viên nào được huấn luyện!',
                    'percent' => 0,
                ], 3600);
                return;
            }

            // 2. Get unanalyzed photos
            $photos = $event->eventPhotos()->where('is_analyzed', false)->get();
            $total = $photos->count();

            if ($total == 0) {
                Cache::put("event_{$eventId}_progress", [
                    'status' => 'Tất cả ảnh đã được phân tích!',
                    'percent' => 100,
                ], 3600);
                return;
            }

            Log::info("Starting AI Analysis for Event ID: {$eventId}. Total photos: {$total}");

            // 3. Process each photo
            foreach ($photos as $index => $photo) {
                $currentPercent = 10 + round(($index / $total) * 90);
                Cache::put("event_{$eventId}_progress", [
                    'status' => "Đang nhận diện khuôn mặt ảnh " . ($index + 1) . "/{$total}...",
                    'percent' => $currentPercent,
                ], 3600);

                $photoPath = storage_path('app/public/' . $photo->path);
                if (!file_exists($photoPath)) {
                    Log::error("Photo file not found: {$photoPath}");
                    continue;
                }

                // Call AI Service
                $saveDir = storage_path('app/public/face_crops');
                
                $response = Http::timeout(120)->attach(
                    'file', file_get_contents($photoPath), basename($photoPath)
                )->post("{$aiServiceUrl}/analyze", [
                    'known_faces_json' => json_encode($knownFaces),
                    'save_dir' => $saveDir
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    
                    // Get image dimensions for percentage calculation
                    $imageSize = getimagesize($photoPath);
                    $imgW = $imageSize[0];
                    $imgH = $imageSize[1];

                    // Create tags for each match
                    foreach ($data['matches'] as $match) {
                        $member = null;
                        $label = 'Chưa rõ';
                        
                        if ($match['code'] !== 'unknown') {
                            $member = Member::where('code', $match['code'])->first();
                            if ($member) {
                                $label = $member->name;
                            }
                        }

                        PhotoTag::create([
                            'event_photo_id' => $photo->id,
                            'member_id' => $member ? $member->id : null,
                            'label' => $label,
                            'x_percent' => ($match['box']['x'] / $imgW) * 100,
                            'y_percent' => ($match['box']['y'] / $imgH) * 100,
                            'width_percent' => ($match['box']['w'] / $imgW) * 100,
                            'height_percent' => ($match['box']['h'] / $imgH) * 100,
                            'face_crop_path' => $match['face_url'] ?? null,
                        ]);
                    }

                    $photo->update(['is_analyzed' => true]);
                    Log::info("Analyzed photo ID: {$photo->id}. Found " . count($data['matches']) . " faces.");
                } else {
                    Log::error("AI Service failed for photo {$photo->id}: " . $response->body());
                }
            }

            Cache::put("event_{$eventId}_progress", [
                'status' => 'Hoàn tất phân tích sự kiện!',
                'percent' => 100,
            ], 3600);

        } catch (\Exception $e) {
            Log::error("AnalyzeEventJob Error: " . $e->getMessage());
            Cache::put("event_{$eventId}_progress", [
                'status' => 'Lỗi hệ thống: ' . $e->getMessage(),
                'percent' => 0,
            ], 3600);
        }
    }
}
