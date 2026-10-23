<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;

class NotificationManagement extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-bell';
    protected static string $view = 'filament.pages.notification-management';
    protected static ?string $navigationLabel = 'Notification';
    protected static ?string $navigationGroup = 'System Management';
    
    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('page_NotificationManagement');
    }

    protected static function isPanelUser(): bool
    {
        return auth()->check() && auth()->user()->hasRole('panel_user');
    }
    
    protected function getHeaderActions(): array
    {
        return [
            Action::make('clearAllNotifications')
                ->label('Clear All Notifications')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function () {
                    $count = DB::table('notifications')->count();
                    DB::table('notifications')->delete();
                    
                    Notification::make()
                        ->title('Notifications Cleared')
                        ->body("Successfully cleared {$count} notifications for all users.")
                        ->success()
                        ->send();
                }),
        ];
    }
}