<?php

namespace App\Filament\Resources\Members;

use App\Filament\Resources\Members\Pages\CreateMember;
use App\Filament\Resources\Members\Pages\EditMember;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Members\Schemas\MemberForm;
use App\Filament\Resources\Members\Tables\MembersTable;
use App\Models\Member;
use BackedEnum;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MemberResource extends Resource
{
    protected static ?string $model = Member::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Thành viên';

    protected static ?string $modelLabel = 'Thành viên';

    protected static ?string $pluralModelLabel = 'Thành viên';

    public static function form(Schema $schema): Schema
    {
        return MemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MembersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Chi tiết thành viên')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Thông tin cơ bản')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('code')->label('Mã định danh'),
                                        TextEntry::make('name')->label('Họ và tên'),
                                        TextEntry::make('role')->label('Vai trò')
                                            ->badge()
                                            ->color(fn (string $state): string => match ($state) {
                                                'Giảng viên' => 'success',
                                                'Sinh viên' => 'info',
                                                'Khách mời' => 'warning',
                                                default => 'gray',
                                            }),
                                        TextEntry::make('created_at')->label('Ngày tham gia')->dateTime('d/m/Y H:i'),
                                    ]),
                            ]),
                        Tab::make('Thư viện ảnh mẫu')
                            ->icon('heroicon-o-camera')
                            ->schema([
                                ImageEntry::make('memberPhotos.photo_path')
                                    ->label('')
                                    ->disk('public')
                                    ->imageSize(180)
                                    ->square()
                                    ->extraImgAttributes([
                                        'class' => 'rounded-xl shadow-sm border border-gray-200',
                                        'loading' => 'lazy',
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembers::route('/'),
            'create' => CreateMember::route('/create'),
            'edit' => EditMember::route('/{record}/edit'),
        ];
    }
}
