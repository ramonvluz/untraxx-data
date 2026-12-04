<?php

namespace App\Providers;

use App\Models\Agent;
use App\Models\Membership;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Place;
use App\Models\Project;
use App\Models\ProjectContribution;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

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
        FilamentTimezone::set(config('app.display_timezone'));

        Relation::enforceMorphMap([
            'agent' => Agent::class,
            'project' => Project::class,
            'occurrence' => Occurrence::class,
            'participation' => Participation::class,
            'membership' => Membership::class,
            'project_contribution' => ProjectContribution::class,
            'place' => Place::class,
        ]);
    }
}
