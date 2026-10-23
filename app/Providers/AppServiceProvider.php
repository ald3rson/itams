<?php

namespace App\Providers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use SocialiteProviders\Manager\SocialiteWasCalled;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Observers\TicketCommentObserver;
use App\Observers\TicketObserver;
use Filament\Facades\Filament;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::unguard();
        Event::listen(function (\SocialiteProviders\Manager\SocialiteWasCalled $event) {
            $event->extendSocialite('azure', \SocialiteProviders\Azure\Provider::class);
        });

        //Ticket::observe(TicketObserver::class);
        //TicketComment::observe(TicketCommentObserver::class);

        Filament::serving(function () {
            Filament::registerNavigationGroups([
                'Ticketing System',
                'Administration',
                'System Management',
            ]);
        });
        
    }
}
