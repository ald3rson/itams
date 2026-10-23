<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Filament\Forms\Components\Select;
use Illuminate\Validation\ValidationException;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';

    protected static ?string $navigationGroup = 'User Management';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('User Details')->schema([
                    Forms\Components\TextInput::make('name')
                        ->required(),
                    Forms\Components\TextInput::make('email')
                        ->email()
                        ->required()
                        ->unique(ignorable: fn ($record) => $record)
                        ->afterStateUpdated(function ($state, $set, $get, $record) {
                            $existingUser = User::where('email', $state)
                                ->where('id', '!=', $record?->id ?? null)
                                ->first();
                            if ($existingUser) {
                                throw ValidationException::withMessages([
                                    'email' => 'The email has already been taken.',
                                ]);
                            }
                        }),
                    Forms\Components\TextInput::make('bureau'),
                    Forms\Components\TextInput::make('division'),
                    Forms\Components\TextInput::make('section'),
                    Forms\Components\TextInput::make('position'),
                    Select::make('roles')
                        ->multiple()
                        ->relationship('roles', 'name')
                        ->preload(),
                    Forms\Components\Hidden::make('created_by')->default(auth()->user()->id),
                    Forms\Components\TextInput::make('password')
                        ->required()
                        ->minLength(8)
                        ->rule(Password::default())
                        ->password()
                        ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                        ->visibleOn('create'),
                ]),
                Forms\Components\Section::make('User Password')->schema([
                    Forms\Components\TextInput::make('password')
                        ->nullable()
                        ->minLength(8)
                        ->rule(Password::default())
                        ->password()
                        ->dehydrated(fn ($state) => filled($state))
                        ->dehydrateStateUsing(fn ($state) => Hash::make($state)),
                ])->visibleOn('edit'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->searchByName($search);
                    })
                    ->sortable(false) // Disable sorting for encrypted field
                    ->getStateUsing(function ($record) {
                        try {
                            // Get the raw encrypted value from database
                            $encryptedName = $record->getRawOriginal('name');
                            if ($encryptedName) {
                                return \Illuminate\Support\Facades\Crypt::decryptString($encryptedName);
                            }
                            return $encryptedName;
                        } catch (\Exception $e) {
                            // If decryption fails, return the original value
                            return $record->getRawOriginal('name');
                        }
                    }),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('bureau')->searchable(),
                Tables\Columns\TextColumn::make('division')->searchable(),
                Tables\Columns\TextColumn::make('section')->searchable(),
                Tables\Columns\TextColumn::make('position')->searchable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}