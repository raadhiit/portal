<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\ManageRoles;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $modelLabel = 'Peran';

    protected static ?string $pluralModelLabel = 'Peran & izin';

    protected static ?int $navigationSort = 15;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama peran')->required()->maxLength(100)->alphaDash()
                ->unique(ignoreRecord: true),
            // Permissions are `<resource>.<action>`, seeded from App\Support\Permissions.
            CheckboxList::make('permissions')->label('Izin')
                ->relationship('permissions', 'name')->columns(3)->bulkToggleable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Peran')->searchable(),
                TextColumn::make('permissions_count')->label('Jumlah izin')->counts('permissions'),
            ])
            ->recordActions([
                // superadmin is implicit (Gate::before); editing or deleting it would only break things.
                EditAction::make()->hidden(fn (Role $record) => $record->name === 'superadmin'),
                DeleteAction::make()->hidden(fn (Role $record) => in_array($record->name, ['superadmin', 'hr_editor'], true)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRoles::route('/')];
    }
}
