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
        
        Cache::put('ai_training_progress', [
            'status' => "Đang khởi động huấn luyện cho {$label}...",
            'percent' => 10,
            'is_training' => true,
        ], 3600);
        
        try {
            $pythonPath = env('PYTHON_PATH', 'python');
            $scriptPath = base_path('python_ai/encode_faces.py');
            
            Log::info("Starting AI Training for {$label}...");
            
            Cache::put('ai_training_progress', [
                'status' => "AI đang học khuôn mặt cho {$label}...",
                'percent' => 40,
                'is_training' => true,
            ], 3600);

            $command = "{$pythonPath} \"{$scriptPath}\"";
            if ($this->member) {
                $command .= " --code " . escapeshellarg($this->member->code);
            }
            
            $result = Process::timeout(600)->run($command);

            Log::info("AI Training Output: " . $result->output());
            if ($result->errorOutput()) {
                Log::warning("AI Training Error Output: " . $result->errorOutput());
            }

            if ($result->successful()) {
                Log::info("AI Training completed successfully.");
                
                if ($this->member) {
                    $this->member->refresh();
                    $this->member->update(['is_trained' => true]);
                } else {
                    \App\Models\Member::query()->update(['is_trained' => true]);
                }
                
                Cache::put('ai_training_progress', [
                    'status' => "Hoàn tất huấn luyện cho {$label}!",
                    'percent' => 100,
                    'is_training' => false,
                ], 3600);
            } else {
                Log::error("AI Training failed: " . $result->errorOutput());
                Cache::put('ai_training_progress', [
                    'status' => "Lỗi: Huấn luyện thất bại!",
                    'percent' => 0,
                    'is_training' => false,
                ], 3600);
            }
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
