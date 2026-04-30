<?php

namespace App\Filament\Resources\Members\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Mã định danh')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->placeholder('VD: TM12'),
                TextInput::make('name')
                    ->label('Họ và tên')
                    ->required()
                    ->placeholder('VD: Nguyễn Văn A'),
                Select::make('role')
                    ->label('Vai trò')
                    ->options([
                        'Giảng viên' => 'Giảng viên',
                        'Sinh viên' => 'Sinh viên',
                        'Khách mời' => 'Khách mời',
                    ])
                    ->placeholder('Chọn vai trò'),
                FileUpload::make('sample_photos')
                    ->label('Ảnh mẫu khuôn mặt')
                    ->multiple()
                    ->image()
                    ->disk('public')
                    ->visibility('public')
                    ->directory('members/samples')
                    ->imageEditor()
                    ->reorderable()
                    ->downloadable()
                    ->maxFiles(10)
                    ->helperText('Tải lên 1 hoặc nhiều ảnh mẫu khuôn mặt. Ảnh rõ ràng, chính diện sẽ cho kết quả nhận diện tốt hơn.'),
            ]);
    }
}
