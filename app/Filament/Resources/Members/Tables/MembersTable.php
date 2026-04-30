<?php

namespace App\Filament\Resources\Members\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Mã')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Họ tên')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Vai trò')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Giảng viên' => 'success',
                        'Sinh viên' => 'info',
                        'Khách mời' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('is_trained')
                    ->label('Trạng thái AI')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Sẵn sàng' : 'Chờ huấn luyện')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('member_photos_count')
                    ->counts('memberPhotos')
                    ->label('Số ảnh mẫu')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                \Filament\Actions\Action::make('retrain_ai')
                    ->label('Huấn luyện lại')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Huấn luyện lại AI cho thành viên')
                    ->modalDescription('Bạn có chắc chắn muốn huấn luyện lại cho thành viên này không? Trạng thái sẽ được chuyển về "Chờ huấn luyện".')
                    ->action(function ($record) {
                        $record->update([
                            'is_trained' => false,
                            'face_vector' => null,
                        ]);

                        \Filament\Notifications\Notification::make()
                            ->title('Đã đặt lại trạng thái cho ' . $record->name)
                            ->body('Thành viên đã sẵn sàng để huấn luyện lại.')
                            ->success()
                            ->send();
                    }),
                ViewAction::make()->label('Chi tiết'),
                EditAction::make(),
                DeleteAction::make()->label('Xóa'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
