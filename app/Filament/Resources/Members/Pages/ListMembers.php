<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\MemberResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMembers extends ListRecords
{
    protected static string $resource = MemberResource::class;

    protected string $view = 'filament.resources.members.pages.list-members';

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('train_ai')
                ->label('Huấn luyện AI')
                ->icon('heroicon-o-academic-cap')
                ->color('success')
                ->action(function () {
                    \App\Jobs\TrainAiJob::dispatch();
                    \Filament\Notifications\Notification::make()
                        ->title('Đang bắt đầu huấn luyện AI...')
                        ->body('Hệ thống đang huấn luyện cho các thành viên có trạng thái "Chờ huấn luyện". Quá trình này chạy ngầm.')
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
