<?php

namespace Tests\Feature;

use App\Filament\Resources\Agents\Pages\ListAgents;
use App\Filament\Resources\Agents\Pages\ViewAgent;
use App\Filament\Resources\Agents\RelationManagers\ContributionsHistoryRelationManager;
use App\Filament\Resources\Occurrences\OccurrenceResource;
use App\Filament\Resources\Occurrences\Pages\ListOccurrences;
use App\Filament\Resources\Places\Pages\ViewPlace;
use App\Filament\Resources\Places\RelationManagers\OccurrencesRelationManager as PlaceOccurrences;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Projects\RelationManagers\OccurrencesRelationManager as ProjectOccurrences;
use App\Filament\Resources\Sources\Pages\EditSource;
use App\Filament\Resources\Sources\RelationManagers\ReferencesRelationManager;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Place;
use App\Models\Project;
use App\Models\ProjectContribution;
use App\Models\Source;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\VocabularySeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Tests\TestCase;

class FinalValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel('admin');
        Filament::bootCurrentPanel();
    }

    private function agent(): Agent
    {
        return Agent::create(['display_name' => 'Agente fictício', 'agent_type_id' => AgentType::firstOrFail()->id]);
    }

    public function test_display_timezone_does_not_shift_historical_dates_or_stored_timestamps(): void
    {
        $agent = $this->agent();
        $agent->updated_at = Carbon::parse('2026-10-16 01:30:00', 'UTC');
        $agent->save();
        $project = Project::create(['name' => 'Projeto fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id, 'start_date' => '2026-10-16']);
        Livewire::test(ListAgents::class)->assertTableColumnFormattedStateSet('updated_at', '15/10/2026 22:30', $agent);
        Livewire::test(ListOccurrences::class)->assertTableColumnFormattedStateSet('start_date', '16/10/2026', $occurrence);
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('2026-10-16 01:30:00', $agent->fresh()->updated_at->format('Y-m-d H:i:s'));
    }

    public function test_all_other_historical_shortcuts_work_for_viewer(): void
    {
        $agent = $this->agent();
        $project = Project::create(['name' => 'Projeto fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $place = Place::create(['name' => 'Lugar fictício']);
        $occurrence->places()->attach($place);
        $contribution = ProjectContribution::create(['agent_id' => $agent->id, 'project_id' => $project->id]);
        $this->actingAs(User::factory()->create(['role' => 'viewer']));
        $projectUrl = ProjectResource::getUrl('view', ['record' => $project]);
        $occurrenceUrl = OccurrenceResource::getUrl('view', ['record' => $occurrence]);
        Livewire::test(ContributionsHistoryRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => ViewAgent::class])
            ->assertActionHasUrl(TestAction::make('abrir')->table($contribution), $projectUrl);
        Livewire::test(ProjectOccurrences::class, ['ownerRecord' => $project, 'pageClass' => ViewProject::class])
            ->assertActionHasUrl(TestAction::make('abrir')->table($occurrence), $occurrenceUrl);
        Livewire::test(PlaceOccurrences::class, ['ownerRecord' => $place, 'pageClass' => ViewPlace::class])
            ->assertActionHasUrl(TestAction::make('abrir')->table($occurrence), $occurrenceUrl);
        $this->get($projectUrl)->assertOk();
        $this->get($occurrenceUrl)->assertOk();
    }

    public function test_each_repeated_participation_can_receive_its_own_source_reference(): void
    {
        $agent = $this->agent();
        $project = Project::create(['name' => 'Projeto fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $source = Source::create(['title' => 'Documento fictício']);
        foreach (['Primeira apresentação', 'Segunda apresentação'] as $program) {
            $participation = Participation::create(['agent_id' => $agent->id, 'occurrence_id' => $occurrence->id, 'program_label' => $program]);
            Livewire::test(ReferencesRelationManager::class, ['ownerRecord' => $source, 'pageClass' => EditSource::class])
                ->callAction(TestAction::make(CreateAction::class)->table(), ['sourceable_type' => 'participation', 'sourceable_id' => $participation->id, 'note' => $program])
                ->assertHasNoActionErrors();
            $this->assertDatabaseHas('source_references', ['sourceable_id' => $participation->id, 'note' => $program]);
        }
        $this->assertSame(2, $source->references()->count());
    }

    public function test_inactive_session_is_invalidated_on_a_real_livewire_update_request(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $key = auth()->guard()->getName();
        Auth::forgetGuards();
        $response = $this->withSession([$key => $editor->id])->get('/admin');
        $response->assertOk();
        $this->assertAuthenticatedAs($editor);
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches);
        $snapshot = html_entity_decode($matches[1], ENT_QUOTES);
        DB::table('users')->where('id', $editor->id)->update(['is_active' => false]);
        Auth::forgetGuards();
        $this->withHeader('X-Livewire', 'true')->postJson(app(HandleRequests::class)->getUpdateUri(), [
            'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => [['path' => '', 'method' => '$refresh', 'params' => []]]]],
        ])->assertForbidden();
        $this->assertGuest();
    }
}
