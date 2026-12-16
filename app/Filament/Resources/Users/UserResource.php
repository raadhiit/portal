<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(255),
            TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Kata sandi')->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')
                ->minLength(12)
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText('Minimal 12 karakter. Kosongkan saat mengedit jika tidak diganti.'),
            Select::make('roles')->label('Peran')->relationship('roles', 'name')->multiple()->preload()
                ->rules([fn (?User $record) => function (string $attribute, mixed $value, Closure $fail) use ($record) {
                    $superadmin = Role::findByName('superadmin')->getKey();
                    if ($record?->isLastActiveSuperadmin() && ! in_array($superadmin, (array) $value)) {
                        $fail(User::LAST_SUPERADMIN_MESSAGE);
                    }
                }]),
            Toggle::make('is_active')->label('Aktif (bisa login)')->default(true)
                ->rules([fn (?User $record) => function (string $attribute, mixed $value, Closure $fail) use ($record) {
                    if (! $value && $record?->isLastActiveSuperadmin()) {
                        $fail(User::LAST_SUPERADMIN_MESSAGE);
                    }
                }]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('roles.name')->label('Peran')->badge(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                IconColumn::make('app_authentication_secret')->label('2FA')->boolean()
                    ->getStateUsing(fn (User $record) => filled($record->app_authentication_secret)),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (User $record) => $record->is(auth()->user()) || $record->isLastActiveSuperadmin()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
