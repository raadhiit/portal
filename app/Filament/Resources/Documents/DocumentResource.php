<?php

namespace App\Filament\Resources\Documents;

use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Document;
use App\Support\Upload;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $modelLabel = 'Dokumen HR Policy';

    protected static ?string $pluralModelLabel = 'Dokumen HR Policy';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            // `type` stays at its default (hr_policy): SOP has no UI in v1.
            TextInput::make('title')->label('Judul')->required()->maxLength(150)->columnSpanFull(),
            Select::make('category_id')->label('Kategori')->relationship('category', 'name')->required()->preload(),
            Select::make('entity_id')->label('PT')->relationship('entity', 'name')
                ->placeholder('Semua PT')->preload(),
            Toggle::make('is_public')->label('Publik (tampil di situs)')->default(true),
            Toggle::make('is_published')->label('Terbit')->default(false),
            Repeater::make('versions')->label('Versi (PDF maks. 10 MB, tepat satu yang berlaku)')
                ->relationship()->columnSpanFull()->addActionLabel('Tambah versi')
                ->schema([
                    FileUpload::make('file_path')->label('PDF')->required()
                        ->disk('private')->directory('documents')->visibility('private')
                        ->acceptedFileTypes(['application/pdf'])
                        ->rules(['mimetypes:application/pdf'])
                        ->maxSize(10240)
                        ->storeFileNamesIn('original_name')
                        ->getUploadedFileNameForStorageUsing(fn ($file) => Upload::name($file)),
                    Hidden::make('original_name'),
                    DatePicker::make('effective_date')->label('Berlaku sejak')->required()->default(now()),
                    Toggle::make('is_current')->label('Versi berlaku'),
                ])
                ->rules([fn () => function (string $attribute, mixed $value, Closure $fail) {
                    $items = collect($value ?? []);
                    if ($items->isNotEmpty() && $items->where('is_current', true)->count() !== 1) {
                        $fail('Tepat satu versi harus ditandai "Versi berlaku".');
                    }
                }]),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->limit(60),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('entity.name')->label('PT')->placeholder('Semua PT'),
                TextColumn::make('currentVersion.version')->label('Versi')->placeholder('-'),
                TextColumn::make('currentVersion.effective_date')->label('Berlaku sejak')->date('d M Y')->placeholder('-'),
                IconColumn::make('is_public')->label('Publik')->boolean(),
                IconColumn::make('is_published')->label('Terbit')->boolean(),
            ])
            ->filters([SelectFilter::make('category_id')->label('Kategori')->relationship('category', 'name')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/create'),
            'edit' => EditDocument::route('/{record}/edit'),
        ];
    }
}
