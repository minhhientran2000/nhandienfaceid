<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventPhoto;
use App\Models\Member;
use App\Models\PhotoTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class AiWebhookController extends Controller
{
    /**
     * Receive face recognition results from Python AI script.
     *
     * Expected JSON payload:
     * {
     *   "event_name": "HNA_CODING_CAMP_2026",
     *   "photo": {
     *     "filename": "IMG_001.jpg",
     *     "width": 1920,
     *     "height": 1080
     *   },
     *   "tags": [
     *     {
     *       "member_code": "TM12" | null,
     *       "member_name": "NguyenVanA" | "Chưa rõ",
     *       "x_percent": 45.0,
     *       "y_percent": 20.0,
     *       "width_percent": 8.5,
     *       "height_percent": 12.0
     *     }
     *   ]
     * }
     */
    public function processResult(Request $request)
    {
        $validated = $request->validate([
            'event_name' => 'required|string|max:255',
            'photo.filename' => 'required|string|max:255',
            'photo.width' => 'required|integer|min:1',
            'photo.height' => 'required|integer|min:1',
            'tags' => 'required|array',
            'tags.*.member_code' => 'nullable|string|max:50',
            'tags.*.member_name' => 'required|string|max:255',
            'tags.*.x_percent' => 'required|numeric|min:0|max:100',
            'tags.*.y_percent' => 'required|numeric|min:0|max:100',
            'tags.*.width_percent' => 'required|numeric|min:0|max:100',
            'tags.*.height_percent' => 'required|numeric|min:0|max:100',
            'tags.*.face_crop_path' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            // Find or create the event
            $event = Event::firstOrCreate(
                ['name' => $validated['event_name']],
                ['date' => now()]
            );

            // Find the existing event photo
            // We search for a photo in this event where the path ends with the given filename
            $eventPhoto = EventPhoto::where('event_id', $event->id)
                ->where('path', 'like', '%' . $validated['photo']['filename'])
                ->first();

            if ($eventPhoto) {
                // Update existing photo
                $eventPhoto->update([
                    'width' => $validated['photo']['width'],
                    'height' => $validated['photo']['height'],
                    'is_analyzed' => true,
                ]);
            } else {
                // Fallback: Create if truly not found (should rarely happen)
                $eventPhoto = EventPhoto::create([
                    'event_id' => $event->id,
                    'path' => 'events/' . $event->id . '/' . $validated['photo']['filename'],
                    'width' => $validated['photo']['width'],
                    'height' => $validated['photo']['height'],
                    'is_analyzed' => true,
                ]);
            }

            // Clear existing tags for this photo (re-processing)
            $eventPhoto->photoTags()->delete();

            // Insert new tags
            $tagsCreated = 0;
            foreach ($validated['tags'] as $tagData) {
                $memberId = null;
                $label = 'Chưa rõ';

                // Look up member by code if provided
                if (!empty($tagData['member_code'])) {
                    $member = Member::where('code', $tagData['member_code'])->first();
                    if ($member) {
                        $memberId = $member->id;
                        $label = $member->name;
                    } else {
                        // Member code exists from AI but not in DB yet
                        $label = $tagData['member_name'] ?? 'Chưa rõ';
                    }
                }

                PhotoTag::create([
                    'event_photo_id' => $eventPhoto->id,
                    'member_id' => $memberId,
                    'x_percent' => $tagData['x_percent'],
                    'y_percent' => $tagData['y_percent'],
                    'width_percent' => $tagData['width_percent'],
                    'height_percent' => $tagData['height_percent'],
                    'label' => $label,
                    'face_crop_path' => $tagData['face_crop_path'] ?? null,
                ]);

                $tagsCreated++;
            }

            DB::commit();

            Log::info("AI Webhook: Processed photo {$validated['photo']['filename']} with {$tagsCreated} tag(s)");

            return response()->json([
                'success' => true,
                'message' => "Processed {$tagsCreated} face(s) for {$validated['photo']['filename']}",
                'event_id' => $event->id,
                'photo_id' => $eventPhoto->id,
                'tags_count' => $tagsCreated,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("AI Webhook Error: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Processing failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getTrainingData(Request $request)
    {
        $code = $request->query('code');
        
        $query = Member::with('memberPhotos');
        
        if ($code) {
            $query->where('code', $code);
        } else {
            // Only get untrained members if no specific code is provided
            $query->where('is_trained', false);
        }
        
        $members = $query->get();
        $data = [];

        foreach ($members as $member) {
            $photos = [];
            foreach ($member->memberPhotos as $photo) {
                $photos[] = [
                    'path' => storage_path('app/public/' . $photo->photo_path),
                ];
            }

            if (!empty($photos)) {
                $data[] = [
                    'code' => $member->code,
                    'name' => $member->name,
                    'photos' => $photos,
                ];
            }
        }

        return response()->json($data);
    }

    public function updateProgress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|integer',
            'status' => 'required|string',
            'percent' => 'required|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $eventId = $request->input('event_id');
        $status = $request->input('status');
        $percent = $request->input('percent');

        Cache::put("event_{$eventId}_progress", [
            'status' => $status,
            'percent' => $percent,
        ], 3600);

        return response()->json(['message' => 'Progress updated']);
    }
}
