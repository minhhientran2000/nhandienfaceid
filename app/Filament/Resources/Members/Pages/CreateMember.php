<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use App\Models\MemberPhoto;
use Filament\Resources\Pages\CreateRecord;

class CreateMember extends CreateRecord
{
    protected static string $resource = MemberResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Remove sample_photos from data (handled after creation)
        unset($data['sample_photos']);
        return $data;
    }

    protected function afterCreate(): void
    {
        $photos = $this->data['sample_photos'] ?? [];
        foreach ($photos as $path) {
            MemberPhoto::create([
                'member_id' => $this->record->id,
                'photo_path' => $path,
            ]);
        }
    }
}
