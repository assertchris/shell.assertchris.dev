<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AccountResource\Pages;
use App\Models\Account;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Section::make('Mail')
                    ->schema([
                        Toggle::make('mail_used')
                            ->default(true)
                            ->live(),
                        Toggle::make('mail_read')
                            ->label('Read')
                            ->helperText('Not yet enforced — mail read endpoints are not built yet.')
                            ->visible(fn (Get $get): bool => (bool) $get('mail_used'))
                            ->hiddenOn('create'),
                        Toggle::make('mail_write')
                            ->label('Write')
                            ->helperText('Not yet enforced — mail write endpoints are not built yet.')
                            ->visible(fn (Get $get): bool => (bool) $get('mail_used'))
                            ->hiddenOn('create'),
                        TextInput::make('mail_host')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => (bool) $get('mail_used')),
                        TextInput::make('mail_port')
                            ->numeric()
                            ->default(993)
                            ->visible(fn (Get $get): bool => (bool) $get('mail_used')),
                        Select::make('mail_encryption')
                            ->options([
                                'ssl' => 'SSL',
                                'tls' => 'TLS',
                                'none' => 'None',
                            ])
                            ->default('ssl')
                            ->visible(fn (Get $get): bool => (bool) $get('mail_used')),
                        TextInput::make('mail_username')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => (bool) $get('mail_used')),
                        static::secretInput('mail_password', 'mail_used', 'password', required: false),
                    ]),
                Section::make('Google Calendar')
                    ->schema([
                        Toggle::make('google_calendar_used')
                            ->default(false)
                            ->live(),
                        Toggle::make('google_calendar_read')
                            ->label('Read')
                            ->visible(fn (Get $get): bool => (bool) $get('google_calendar_used'))
                            ->hiddenOn('create'),
                        Toggle::make('google_calendar_write')
                            ->label('Write')
                            ->visible(fn (Get $get): bool => (bool) $get('google_calendar_used'))
                            ->hiddenOn('create'),
                        Action::make('connectGoogle')
                            ->label('Connect Google Account')
                            ->url(fn (Account $record): string => route('google.redirect', $record))
                            ->visible(fn (Get $get, ?Account $record): bool => $record !== null && $get('google_calendar_used') && ! $record->isGoogleCalendarConnected()),
                        Action::make('disconnectGoogle')
                            ->label('Disconnect Google')
                            ->requiresConfirmation()
                            ->action(function (Account $record): void {
                                $record->update([
                                    'google_calendar_access_token' => null,
                                    'google_calendar_refresh_token' => null,
                                    'google_calendar_token_expires_at' => null,
                                    'google_calendar_used' => false,
                                ]);
                                Notification::make()->title('Google Calendar disconnected.')->success()->send();
                            })
                            ->visible(fn (Get $get, ?Account $record): bool => $record !== null && $get('google_calendar_used') && $record->isGoogleCalendarConnected()),
                    ]),
                Section::make('Slack')
                    ->schema([
                        Toggle::make('slack_used')
                            ->default(false)
                            ->live(),
                        Toggle::make('slack_read')
                            ->label('Read')
                            ->visible(fn (Get $get): bool => (bool) $get('slack_used'))
                            ->hiddenOn('create'),
                        Toggle::make('slack_write')
                            ->label('Write')
                            ->visible(fn (Get $get): bool => (bool) $get('slack_used'))
                            ->hiddenOn('create'),
                        Action::make('connectSlack')
                            ->label('Connect Slack')
                            ->url(fn (Account $record): string => route('slack.redirect', $record))
                            ->visible(fn (Get $get, ?Account $record): bool => $record !== null && $get('slack_used') && ! $record->isSlackConnected()),
                        Action::make('disconnectSlack')
                            ->label('Disconnect Slack')
                            ->requiresConfirmation()
                            ->action(function (Account $record): void {
                                $record->update([
                                    'slack_access_token' => null,
                                    'slack_team_id' => null,
                                    'slack_team_name' => null,
                                    'slack_used' => false,
                                ]);
                                Notification::make()->title('Slack disconnected.')->success()->send();
                            })
                            ->visible(fn (Get $get, ?Account $record): bool => $record !== null && $get('slack_used') && $record->isSlackConnected()),
                    ]),
                Section::make('GitHub')
                    ->schema([
                        Toggle::make('github_used')
                            ->default(false)
                            ->live(),
                        static::secretInput('github_pat', 'github_used', 'PAT'),
                    ]),
                Section::make('Laravel Cloud')
                    ->schema([
                        Toggle::make('laravel_cloud_used')
                            ->default(false)
                            ->live(),
                        static::secretInput('laravel_cloud_api_token', 'laravel_cloud_used', 'token'),
                    ]),
                Section::make('Linear')
                    ->schema([
                        Toggle::make('linear_used')
                            ->default(false)
                            ->live(),
                        static::secretInput('linear_api_token', 'linear_used', 'token'),
                    ]),
            ]);
    }

    /**
     * A masked, revealable secret field shown while its service toggle is on.
     * Required on create when the service is on; on edit a blank value keeps
     * the stored secret.
     */
    protected static function secretInput(string $name, string $usedField, string $noun, bool $required = true): TextInput
    {
        return TextInput::make($name)
            ->password()
            ->revealable()
            ->visible(fn (Get $get): bool => (bool) $get($usedField))
            ->required(fn (Get $get, string $operation): bool => $required && $operation === 'create' && (bool) $get($usedField))
            ->dehydrateStateUsing(fn (?string $state, ?Account $record): ?string => filled($state) ? $state : $record?->{$name})
            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? "Leave blank to keep the current {$noun}." : null);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('mail_used')
                    ->label('Mail')
                    ->boolean(),
                IconColumn::make('google_calendar_used')
                    ->label('Calendar')
                    ->boolean(),
                IconColumn::make('slack_used')
                    ->label('Slack')
                    ->boolean(),
                IconColumn::make('github_used')
                    ->label('GitHub')
                    ->boolean(),
                IconColumn::make('laravel_cloud_used')
                    ->label('Laravel Cloud')
                    ->boolean(),
                IconColumn::make('linear_used')
                    ->label('Linear')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                EditAction::make()->icon(null),
                DeleteAction::make()->icon(null),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccounts::route('/'),
            'create' => Pages\CreateAccount::route('/create'),
            'edit' => Pages\EditAccount::route('/{record}/edit'),
        ];
    }
}
