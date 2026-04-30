<?php

namespace App\Filament\Resources\Events\Tables;

use App\Filament\Resources\Events\EventResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Tên sự kiện')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('date')
                    ->label('Ngày tổ chức')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('event_photos_count')
                    ->counts('eventPhotos')
                    ->label('Số ảnh')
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
                Action::make('photos')
                    ->label('Xem ảnh')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->url(fn ($record) => EventResource::getUrl('photos', ['record' => $record])),
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
