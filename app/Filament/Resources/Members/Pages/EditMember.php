<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use App\Models\MemberPhoto;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditMember extends EditRecord
{
    protected static string $resource = MemberResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load existing sample photos into form
        $data['sample_photos'] = $this->record->memberPhotos
            ->pluck('photo_path')
            ->toArray();
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['sample_photos']);
        return $data;
    }

    protected function afterSave(): void
    {
        $newPhotos = $this->data['sample_photos'] ?? [];
        $existingPhotos = $this->record->memberPhotos->pluck('photo_path')->toArray();

        // Delete removed photos
        $removed = array_diff($existingPhotos, $newPhotos);
        foreach ($removed as $path) {
            Storage::disk('public')->delete($path);
            $this->record->memberPhotos()->where('photo_path', $path)->delete();
        }

        // Add new photos
        $added = array_diff($newPhotos, $existingPhotos);
        foreach ($added as $path) {
            MemberPhoto::create([
                'member_id' => $this->record->id,
                'photo_path' => $path,
            ]);
        }
    }
}
