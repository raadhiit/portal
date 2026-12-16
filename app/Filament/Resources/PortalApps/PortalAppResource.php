<?php

namespace App\Filament\Resources\PortalApps;

use App\Filament\Resources\PortalApps\Pages\ManagePortalApps;
use App\Models\PortalApp;
use App\Support\Upload;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PortalAppResource extends Resource
{
    protected static ?string $model = PortalApp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $modelLabel = 'Aplikasi';

    protected static ?string $pluralModelLabel = 'Aplikasi';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(60),
            // http/https only: rejects javascript:, data:, ftp: etc.
            TextInput::make('url')->label('URL')->required()->maxLength(2048)->rules(['url:http,https']),
            TextInput::make('description')->label('Deskripsi singkat')->maxLength(60),
            FileUpload::make('icon_path')->label('Ikon (PNG/WebP, persegi, min 128 px, maks 512 KB)')
                ->disk('uploads')->directory('icons')->visibility('public')
                ->image()->acceptedFileTypes(['image/png', 'image/webp'])
                ->rules(['mimetypes:image/png,image/webp', fn () => Upload::squareImage(128)])
                ->maxSize(512)
                ->getUploadedFileNameForStorageUsing(fn ($file) => Upload::name($file)),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0)->required(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('icon_path')->label('Ikon')->disk('uploads'),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('url')->label('URL')->limit(40),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('sort_order')->label('Urutan')->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePortalApps::route('/')];
    }
}
