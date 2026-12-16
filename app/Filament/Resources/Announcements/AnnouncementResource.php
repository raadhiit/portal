<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
use App\Support\Upload;
use BackedEnum;
use Carbon\Carbon;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $modelLabel = 'Pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Judul')->required()->maxLength(150)->columnSpanFull(),
            Textarea::make('excerpt')->label('Ringkasan')->required()->maxLength(200)->rows(2)->columnSpanFull(),
            Textarea::make('body')->label('Isi (teks polos)')->rows(10)->columnSpanFull()
                ->helperText('Teks polos. Baris baru dipertahankan, HTML tidak diizinkan.'),
            TextInput::make('sender_unit')->label('Unit pengirim')->required()->maxLength(40),
            Select::make('entity_id')->label('PT')->relationship('entity', 'name')
                ->placeholder('Semua PT')->preload(),
            DateTimePicker::make('published_at')->label('Tanggal terbit')->default(now()),
            DateTimePicker::make('expires_at')->label('Kedaluwarsa (hilang dari Home)')->after('published_at'),
            Toggle::make('is_published')->label('Terbit')->default(false),
            Toggle::make('is_featured')->label('Unggulan (carousel, maks. 3)')->default(false)
                ->rules([fn (Get $get, ?Announcement $record) => self::featuredLimitRule($get, $record)]),
            Repeater::make('attachments')->label('Lampiran (PDF/PNG/JPG/WebP, maks. 5 MB)')
                ->relationship()->columnSpanFull()->defaultItems(0)->maxItems(10)->addActionLabel('Tambah lampiran')
                ->schema([
                    FileUpload::make('path')->label('Berkas')->required()
                        ->disk('private')->directory('attachments')->visibility('private')
                        ->acceptedFileTypes(['application/pdf', 'image/png', 'image/jpeg', 'image/webp'])
                        ->rules(['mimetypes:application/pdf,image/png,image/jpeg,image/webp'])
                        ->maxSize(5120)
                        ->storeFileNamesIn('original_name')
                        ->getUploadedFileNameForStorageUsing(fn ($file) => Upload::name($file)),
                    Hidden::make('original_name'),
                ]),
        ])->columns(2);
    }

    /** At most 3 active featured announcements (contract section 3). */
    public static function featuredLimitRule(Get $get, ?Announcement $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
            $expires = $get('expires_at');
            $active = $value && $get('is_published') && (! $expires || Carbon::parse($expires)->isFuture());

            if ($active && Announcement::activeFeaturedCount($record?->getKey()) >= 3) {
                $fail('Sudah ada 3 pengumuman unggulan aktif. Matikan salah satunya dulu.');
            }
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->limit(60),
                TextColumn::make('sender_unit')->label('Unit'),
                TextColumn::make('entity.name')->label('PT')->placeholder('Semua PT'),
                TextColumn::make('published_at')->label('Terbit')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('expires_at')->label('Kedaluwarsa')->dateTime('d M Y H:i')->placeholder('-'),
                IconColumn::make('is_published')->label('Terbit')->boolean(),
                IconColumn::make('is_featured')->label('Unggulan')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_published')->label('Terbit')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnnouncements::route('/'),
            'create' => CreateAnnouncement::route('/create'),
            'edit' => EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
