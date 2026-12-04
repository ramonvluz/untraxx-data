<?php

namespace Tests\Feature;

use App\Filament\Resources\Agents\Pages\CreateAgent;
use App\Filament\Resources\Agents\Pages\ListAgents;
use App\Filament\Resources\Occurrences\Pages\CreateOccurrence;
use App\Filament\Resources\Occurrences\Pages\EditOccurrence;
use App\Filament\Resources\Occurrences\RelationManagers\ParticipationsRelationManager;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Language;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Place;
use App\Models\PlaceType;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel('admin');
    }

    public function test_agent_form_creates_canonical_draft(): void
    {
        $type = AgentType::where('name', 'Pessoa')->firstOrFail();

        Livewire::test(CreateAgent::class)
            ->fillForm(['display_name' => 'Artista Fictícia', 'agent_type_id' => $type->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $agent = Agent::where('display_name', 'Artista Fictícia')->firstOrFail();
        $this->assertMatchesRegularExpression('/^AGT-[0-9A-HJKMNP-TV-Z]{26}$/', $agent->id);
        $this->assertSame('draft', $agent->data_status);
    }

    public function test_participation_form_keeps_languages_and_roles_separate(): void
    {
        $agent = Agent::create([
            'display_name' => 'Agente Fictício',
            'agent_type_id' => AgentType::firstOrFail()->id,
        ]);
        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $language = Language::where('name', 'Música')->firstOrFail();
        $role = Role::where('name', 'DJ')->firstOrFail();

        Livewire::test(ParticipationsRelationManager::class, [
            'ownerRecord' => $occurrence,
            'pageClass' => EditOccurrence::class,
        ])->callAction(TestAction::make(CreateAction::class)->table(), [
            'agent_id' => $agent->id,
            'credit_name' => 'Crédito Fictício',
            'start_time' => '23:00',
            'end_time' => '02:00',
            'languages' => [$language->id],
            'roles' => [$role->id],
            'data_status' => 'draft',
        ])->assertHasNoActionErrors();

        $participation = Participation::firstOrFail();
        $this->assertSame($agent->id, $participation->agent_id);
        $this->assertSame('23:00:00', $participation->start_time);
        $this->assertSame('02:00:00', $participation->end_time);
        $this->assertSame([$language->id], $participation->languages()->pluck('languages.id')->all());
        $this->assertSame([$role->id], $participation->roles()->pluck('roles.id')->all());
    }

    public function test_agent_list_keeps_records_without_institutional_who_crosses_tab(): void
    {
        $type = AgentType::firstOrFail();
        $crossed = Agent::create(['display_name' => 'Participante Fictício', 'agent_type_id' => $type->id]);
        $other = Agent::create(['display_name' => 'Outro Agente Fictício', 'agent_type_id' => $type->id]);
        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        Participation::create(['occurrence_id' => $occurrence->id, 'agent_id' => $crossed->id]);

        Livewire::test(ListAgents::class)
            ->assertDontSee('Quem atravessa')
            ->assertCanSeeTableRecords([$crossed, $other]);
    }

    public function test_quick_agent_creation_in_participation_uses_canonical_agent(): void
    {
        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $type = AgentType::firstOrFail();

        Livewire::test(ParticipationsRelationManager::class, [
            'ownerRecord' => $occurrence,
            'pageClass' => EditOccurrence::class,
        ])->callAction([
            TestAction::make(CreateAction::class)->table(),
            TestAction::make('createOption')->schemaComponent('agent_id'),
        ], [
            'display_name' => 'Novo Agente Fictício',
            'agent_type_id' => $type->id,
        ])->assertHasNoActionErrors()
            ->callMountedAction()->assertHasNoActionErrors();

        $agent = Agent::where('display_name', 'Novo Agente Fictício')->firstOrFail();
        $this->assertSame('draft', $agent->data_status);
        $this->assertSame(1, Agent::whereKey($agent->id)->count());
        $this->assertSame($agent->id, Participation::firstOrFail()->agent_id);
    }

    public function test_quick_place_creation_is_attached_to_the_new_occurrence(): void
    {
        $project = Project::create(['name' => 'Projeto Fictício']);
        $type = PlaceType::firstOrFail();

        Livewire::test(CreateOccurrence::class)
            ->fillForm(['project_id' => $project->id])
            ->callAction(TestAction::make('createOption')->schemaComponent('places'), [
                'name' => 'Lugar Fictício',
                'place_type_id' => $type->id,
                'city' => 'Cidade Fictícia',
            ])->assertHasNoActionErrors()
            ->call('create')->assertHasNoFormErrors();

        $place = Place::where('name', 'Lugar Fictício')->firstOrFail();
        $this->assertSame('draft', $place->data_status);
        $this->assertSame([$place->id], Occurrence::firstOrFail()->places()->pluck('places.id')->all());
    }

    public function test_archived_project_and_place_remain_editable_in_existing_history(): void
    {
        $project = Project::create(['name' => 'Projeto Fictício', 'is_active' => false]);
        $place = Place::create(['name' => 'Lugar Fictício', 'is_active' => false]);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $occurrence->places()->attach($place);

        Livewire::test(EditOccurrence::class, ['record' => $occurrence->id])
            ->assertSchemaStateSet(['project_id' => $project->id, 'places' => [$place->id]])
            ->fillForm(['notes' => 'Complemento fictício'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame($project->id, $occurrence->refresh()->project_id);
        $this->assertSame([$place->id], $occurrence->places()->pluck('places.id')->all());
    }

    public function test_partial_dates_and_verified_edits_keep_their_meaning(): void
    {
        $project = Project::create(['name' => 'Projeto Fictício']);

        Livewire::test(CreateOccurrence::class)
            ->fillForm(['project_id' => $project->id, 'end_date' => '2020-05-12', 'data_status' => 'verified'])
            ->call('create')->assertHasNoFormErrors();

        $occurrence = Occurrence::firstOrFail();
        $this->assertNull($occurrence->start_date);
        $this->assertSame('2020-05-12', $occurrence->end_date->toDateString());

        Livewire::test(EditOccurrence::class, ['record' => $occurrence->id])
            ->fillForm(['notes' => 'Correção fictícia'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame('verified', $occurrence->refresh()->data_status);
    }
}
