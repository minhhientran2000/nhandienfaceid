<?php

namespace App\Filament\Resources\Events\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Tên sự kiện')
                    ->required()
                    ->placeholder('VD: HNA CODING CAMP 2026'),
                DatePicker::make('date')
                    ->label('Ngày tổ chức')
                    ->placeholder('Chọn ngày'),
            ]);
    }
}
