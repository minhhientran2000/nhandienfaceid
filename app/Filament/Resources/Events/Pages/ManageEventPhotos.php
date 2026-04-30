<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\EventPhoto;
use App\Models\Member;
use App\Models\MemberPhoto;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class ManageEventPhotos extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = EventResource::class;

    protected string $view = 'filament.resources.events.pages.manage-event-photos';

    public Event $record;

    public function mount(Event $record): void
    {
        $this->record = $record;
    }

    public function getTitle(): string
    {
        return 'Ảnh sự kiện: ' . $this->record->name;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(EventPhoto::where('event_id', $this->record->id))
            ->columns([
                ImageColumn::make('path')
                    ->label('Hình ảnh')
                    ->disk('public')
                    ->width(200)
                    ->height(120)
                    ->extraAttributes(['class' => 'rounded-lg border shadow-sm'])
                    ->openUrlInNewTab(),
                TextColumn::make('path')
                    ->label('Thông tin file')
                    ->formatStateUsing(fn ($state) => basename($state))
                    ->description(fn ($record) => "Kích thước: {$record->width}x{$record->height}px")
                    ->searchable(),
                TextColumn::make('photo_tags_count')
                    ->counts('photoTags')
                    ->label('Khuôn mặt')
                    ->badge()
                    ->color('success'),
                IconColumn::make('is_analyzed')
                    ->label('Trạng thái')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('warning'),
            ])
            ->filters([
                SelectFilter::make('is_analyzed')
                    ->label('Trạng thái phân tích')
                    ->options([
                        '1' => 'Đã phân tích',
                        '0' => 'Chưa phân tích',
                    ]),
            ])
            ->actions([
                Action::make('view_analysis')
                    ->label('Xem phân tích')
                    ->icon('heroicon-o-magnifying-glass-circle')
                    ->color('info')
                    ->modalHeading('Chi tiết nhận diện khuôn mặt')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Đóng')
                    ->modalWidth('6xl')
                    ->modalContent(fn (EventPhoto $record) => view('filament.resources.events.components.photo-analysis-modal', [
                        'photo' => $record,
                        'tags' => $record->photoTags()->with('member')->get(),
                    ])),
                Action::make('re_analyze')
                    ->label('Phân tích lại')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (EventPhoto $record) {
                        $record->update(['is_analyzed' => false]);
                        $record->photoTags()->delete();
                        
                        Notification::make()
                            ->title('Đã chuyển trạng thái về chờ phân tích!')
                            ->body('Ảnh này sẽ được xử lý khi bạn nhấn "Phân tích ảnh mới".')
                            ->success()
                            ->send();
                    }),
            ])
            ->headerActions([
                //
            ])
            ->bulkActions([
                //
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload_photos')
                ->label('Tải ảnh lên')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->form([
                    FileUpload::make('photos')
                        ->label('Chọn ảnh sự kiện')
                        ->multiple()
                        ->image()
                        ->disk('public')
                        ->directory('events/' . ($this->record->id ?? 'temp'))
                        ->maxFiles(50)
                        ->helperText('Có thể tải nhiều ảnh cùng lúc (tối đa 50 ảnh)'),
                ])
                ->action(function (array $data): void {
                    $count = 0;
                    foreach ($data['photos'] as $path) {
                        // Get image dimensions
                        $fullPath = Storage::disk('public')->path($path);
                        $imageSize = @getimagesize($fullPath);
                        $width = $imageSize[0] ?? 0;
                        $height = $imageSize[1] ?? 0;

                        EventPhoto::create([
                            'event_id' => $this->record->id,
                            'path' => $path,
                            'width' => $width,
                            'height' => $height,
                        ]);
                        $count++;
                    }

                    Notification::make()
                        ->title("Đã tải lên {$count} ảnh thành công!")
                        ->success()
                        ->send();
                }),

            Action::make('analyze')
                ->label('🤖 Phân tích ảnh mới')
                ->icon('heroicon-o-cpu-chip')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Xác nhận phân tích ảnh mới')
                ->modalDescription('Hệ thống sẽ quét và chỉ phân tích những ảnh chưa được xử lý trước đó. Điều này giúp tiết kiệm thời gian và tài nguyên.')
                ->modalSubmitActionLabel('Bắt đầu phân tích')
                ->action(function (): void {
                    $this->runAiAnalysis();
                }),

            Action::make('back')
                ->label('Quay lại')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(EventResource::getUrl('index')),
        ];
    }

    protected function runAiAnalysis(): void
    {
        $event = $this->record;
        $photos = $event->eventPhotos;

        if ($photos->isEmpty()) {
            Notification::make()
                ->title('Không có ảnh nào để phân tích!')
                ->warning()
                ->send();
            return;
        }

        $memberPhotos = MemberPhoto::with('member')->get();
        if ($memberPhotos->isEmpty()) {
            Notification::make()
                ->title('Chưa có ảnh mẫu thành viên!')
                ->body('Vui lòng thêm ảnh mẫu cho các thành viên trước khi phân tích.')
                ->danger()
                ->send();
            return;
        }

        // Dispatch job
        \App\Jobs\AnalyzeEventJob::dispatch($event);

        Notification::make()
            ->title('Đã đưa vào hàng đợi!')
            ->body('Tiến trình phân tích AI đang chạy ngầm. Tiến độ sẽ hiển thị trên màn hình.')
            ->success()
            ->send();
    }
}
