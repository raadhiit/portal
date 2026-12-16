<?php

namespace App\Filament\Resources\SiteSettings;

use App\Filament\Resources\SiteSettings\Pages\ManageSiteSettings;
use App\Models\SiteSetting;
use App\Support\Upload;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteSettingResource extends Resource
{
    protected static ?string $model = SiteSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $modelLabel = 'Pengaturan situs';

    protected static ?string $pluralModelLabel = 'Pengaturan situs';

    protected static ?int $navigationSort = 60;

    /** Single settings row: it is edited, never created or deleted. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('site_name')->label('Nama portal')->required()->maxLength(255),
            FileUpload::make('logo_path')->label('Logo (PNG/WebP/JPG, maks 1 MB)')
                ->disk('uploads')->directory('logo')->visibility('public')
                ->image()->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])
                ->rules(['mimetypes:image/png,image/webp,image/jpeg'])
                ->maxSize(1024)
                ->getUploadedFileNameForStorageUsing(fn ($file) => Upload::name($file)),
            TextInput::make('hr_contact_email')->label('Email HR')->email()->required()->maxLength(255),
            TextInput::make('hr_contact_phone')->label('Telepon HR')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([
                TextColumn::make('site_name')->label('Nama portal'),
                TextColumn::make('hr_contact_email')->label('Email HR'),
                TextColumn::make('hr_contact_phone')->label('Telepon HR'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSiteSettings::route('/')];
    }
}
