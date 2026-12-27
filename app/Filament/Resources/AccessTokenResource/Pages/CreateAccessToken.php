<?php

namespace App\Filament\Resources\AccessTokenResource\Pages;

use App\Filament\Resources\AccessTokenResource;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAccessToken extends CreateRecord
{
    protected static string $resource = AccessTokenResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();

        $token = $user->createToken(
            name: $data['name'],
            expiresAt: filled($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at']) : null,
        );

        $this->plainTextToken = $token->plainTextToken;

        return $token->accessToken;
    }

    protected ?string $plainTextToken = null;

    protected function afterCreate(): void
    {
        $notification = Notification::make()
            ->success()
            ->title('Token created')
            ->body("Copy your token now — it won't be shown again:<br><br><code>{$this->plainTextToken}</code>")
            ->persistent();

        $this->dispatch('notificationSent', notification: $notification->toArray());

        $this->halt();
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }
}
