<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $modelLabel = 'Audit log';

    protected static ?string $pluralModelLabel = 'Audit log';

    protected static ?int $navigationSort = 70;

    // Read-only, even for superadmin (Gate::before would otherwise allow writes).
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('user.name')->label('Pengguna')->placeholder('-'),
                TextColumn::make('action')->label('Aksi')->badge()
                    ->formatStateUsing(fn ($state) => ['created' => 'Dibuat', 'updated' => 'Diubah', 'deleted' => 'Dihapus'][$state] ?? $state),
                TextColumn::make('auditable_type')->label('Data')->formatStateUsing(fn ($state) => class_basename($state)),
                TextColumn::make('auditable_id')->label('ID'),
                TextColumn::make('changes')->label('Perubahan')
                    ->formatStateUsing(fn ($state) => json_encode($state, JSON_UNESCAPED_UNICODE))->limit(80)
                    ->tooltip(fn ($state) => json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
                TextColumn::make('ip')->label('IP'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAuditLogs::route('/')];
    }
}
