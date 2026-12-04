<?php

namespace Tests\Feature;

use App\Actions\DeleteVocabulary;
use App\Filament\Forms\VocabularyFields;
use App\Filament\RelationManagers\LinksRelationManager;
use App\Filament\RelationManagers\SourceReferencesRelationManager;
use App\Filament\Resources\Agents\Pages\CreateAgent;
use App\Filament\Resources\Agents\Pages\EditAgent;
use App\Filament\Resources\Agents\RelationManagers\MembershipsRelationManager;
use App\Filament\Resources\Occurrences\Pages\CreateOccurrence;
use App\Filament\Resources\Occurrences\Pages\EditOccurrence;
use App\Filament\Resources\Occurrences\RelationManagers\ParticipationsRelationManager;
use App\Filament\Resources\Places\Pages\CreatePlace;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\RelationManagers\ContributionsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\OccurrencesRelationManager;
use App\Filament\Resources\Sources\Pages\CreateSource;
use App\Filament\Resources\Sources\Pages\EditSource;
use App\Filament\Resources\Sources\Pages\ListSources;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Category;
use App\Models\Language;
use App\Models\LinkType;
use App\Models\Membership;
use App\Models\MembershipRole;
use App\Models\Occurrence;
use App\Models\OccurrenceFormat;
use App\Models\Participation;
use App\Models\Place;
use App\Models\PlaceType;
use App\Models\Project;
use App\Models\ProjectContribution;
use App\Models\Role;
use App\Models\Source;
use App\Models\SourceType;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VocabularyRefinementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private const VOCABULARIES = [
        AgentType::class => ['AgentTypes', 'AgentType'],
        Language::class => ['Languages', 'Language'],
        Category::class => ['Categories', 'Category'],
        OccurrenceFormat::class => ['OccurrenceFormats', 'OccurrenceFormat'],
        PlaceType::class => ['PlaceTypes', 'PlaceType'],
        Role::class => ['Roles', 'Role'],
        MembershipRole::class => ['MembershipRoles', 'MembershipRole'],
        LinkType::class => ['LinkTypes', 'LinkType'],
        SourceType::class => ['SourceTypes', 'SourceType'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');
        Filament::bootCurrentPanel();
    }

    private function agent(): Agent
    {
        return Agent::create(['display_name' => 'Agente fictício', 'agent_type_id' => AgentType::firstOrFail()->id]);
    }

    public function test_all_admin_forms_normalize_names_and_reject_duplicates_before_writing(): void
    {
        foreach (self::VOCABULARIES as $model => [$plural, $singular]) {
            $create = "App\\Filament\\Resources\\$plural\\Pages\\Create$singular";
            $edit = "App\\Filament\\Resources\\$plural\\Pages\\Edit$singular";
            Livewire::test($create)->fillForm(['name' => "  Ensaio\u{00A0}  Técnico  "])->call('create')->assertHasNoFormErrors();
            $record = $model::where('name', 'Ensaio Técnico')->firstOrFail();
            Livewire::test($create)->fillForm(['name' => 'ENSAIO   TÉCNICO'])->call('create')->assertHasFormErrors(['name' => 'unique']);
            Livewire::test($edit, ['record' => $record->id])->fillForm(['name' => '  Ensaio   revisto '])->call('save')->assertHasNoFormErrors();
            $this->assertSame('Ensaio revisto', $record->refresh()->name);
            Livewire::test($create)->fillForm(['name' => " \t "])->call('create')->assertHasFormErrors(['name' => 'required']);
        }
    }

    public function test_every_vocabulary_policy_and_quick_create_callback_enforce_admin_only(): void
    {
        foreach (['editor', 'viewer'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user);
            foreach (array_keys(self::VOCABULARIES) as $model) {
                foreach (['viewAny', 'create'] as $ability) {
                    $this->assertFalse(Gate::allows($ability, $model));
                }
                $select = VocabularyFields::select(Select::make('vocabulary_id'), $model, 'Novo valor');
                try {
                    ($select->getCreateOptionUsing())(['name' => 'Criação não autorizada']);
                    $this->fail('A criação de vocabulário deve exigir Administrador.');
                } catch (AuthorizationException) {
                    $this->assertSame(0, $model::where('name', 'Criação não autorizada')->count());
                }
            }
        }
        $this->actingAs($this->admin);
        foreach (array_keys(self::VOCABULARIES) as $model) {
            $this->assertTrue(Gate::allows('viewAny', $model));
            $this->assertTrue(Gate::allows('create', $model));
        }
    }

    public function test_single_select_quick_creation_preserves_partially_filled_forms(): void
    {
        $project = Project::create(['name' => 'Projeto fictício']);
        $cases = [
            [CreateAgent::class, 'agent_type_id', AgentType::class, Agent::class, ['display_name' => 'Agente contextual']],
            [CreateOccurrence::class, 'occurrence_format_id', OccurrenceFormat::class, Occurrence::class, ['project_id' => $project->id, 'name' => 'Ocorrência contextual']],
            [CreatePlace::class, 'place_type_id', PlaceType::class, Place::class, ['name' => 'Lugar contextual', 'city' => 'Cidade fictícia']],
            [CreateSource::class, 'source_type_id', SourceType::class, Source::class, ['title' => 'Fonte contextual', 'reference' => 'Referência preservada']],
        ];
        foreach ($cases as [$page, $field, $model, $recordModel, $data]) {
            $component = Livewire::test($page)->fillForm($data)
                ->callAction(TestAction::make('createOption')->schemaComponent($field), ['name' => 'Tipo contextual fictício'])
                ->assertHasNoActionErrors();
            $type = $model::where('name', 'Tipo contextual fictício')->firstOrFail();
            $component->assertSchemaStateSet($data + [$field => $type->id])->call('create')->assertHasNoFormErrors();
            $this->assertSame($type->id, $recordModel::query()->latest('id')->firstOrFail()->{$field});
        }
    }

    public function test_multiple_select_quick_creation_keeps_existing_choices_and_selects_the_new_one(): void
    {
        foreach ([
            [CreateAgent::class, 'languages', Language::class, ['display_name' => 'Agente de linguagem', 'agent_type_id' => AgentType::firstOrFail()->id]],
            [CreateProject::class, 'categories', Category::class, ['name' => 'Projeto de categoria']],
        ] as [$page, $field, $model, $data]) {
            $existing = $model::firstOrFail();
            $component = Livewire::test($page)->fillForm($data + [$field => [$existing->id]])
                ->callAction(TestAction::make('createOption')->schemaComponent($field), ['name' => 'Valor múltiplo fictício'])
                ->assertHasNoActionErrors();
            $created = $model::where('name', 'Valor múltiplo fictício')->firstOrFail();
            $component->assertSchemaStateSet([$field => [$existing->id, $created->id]])->call('create')->assertHasNoFormErrors();
        }
    }

    public function test_nested_source_type_creation_preserves_both_parent_forms_and_source_reference(): void
    {
        $agent = $this->agent();
        $component = Livewire::test(SourceReferencesRelationManager::class, ['ownerRecord' => $agent, 'pageClass' => EditAgent::class])
            ->mountAction(TestAction::make(CreateAction::class)->table())->fillForm(['note' => 'Nota de vínculo preservada'])
            ->mountAction(TestAction::make('createOption')->schemaComponent('source_id'))
            ->fillForm(['title' => 'Fonte aninhada fictícia', 'reference' => 'Referência aninhada preservada'])
            ->callAction(TestAction::make('createOption')->schemaComponent('source_type_id'), ['name' => 'Tipo de fonte aninhado'])
            ->assertHasNoActionErrors();
        $type = SourceType::where('name', 'Tipo de fonte aninhado')->firstOrFail();
        $component->assertSchemaStateSet(['title' => 'Fonte aninhada fictícia', 'reference' => 'Referência aninhada preservada', 'source_type_id' => $type->id])
            ->callMountedAction()->assertHasNoActionErrors();
        $source = Source::where('title', 'Fonte aninhada fictícia')->firstOrFail();
        $component->assertSchemaStateSet(['source_id' => $source->id, 'note' => 'Nota de vínculo preservada'])
            ->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame($type->id, $source->source_type_id);
        $this->assertDatabaseHas('source_references', ['source_id' => $source->id, 'sourceable_id' => $agent->id, 'note' => 'Nota de vínculo preservada']);
    }

    public function test_quick_creation_also_works_when_editing_an_existing_source_and_filters_use_the_relation(): void
    {
        $type = SourceType::create(['name' => 'Tipo antigo']);
        $source = Source::create(['title' => 'Fonte em edição', 'source_type_id' => $type->id, 'notes' => 'Texto já existente']);
        $component = Livewire::test(EditSource::class, ['record' => $source->id])->fillForm(['title' => 'Título parcialmente editado'])
            ->callAction(TestAction::make('createOption')->schemaComponent('source_type_id'), ['name' => 'Tipo novo'])
            ->assertHasNoActionErrors();
        $created = SourceType::where('name', 'Tipo novo')->firstOrFail();
        $component->assertSchemaStateSet(['title' => 'Título parcialmente editado', 'source_type_id' => $created->id, 'notes' => 'Texto já existente'])
            ->call('save')->assertHasNoFormErrors();
        $other = Source::create(['title' => 'Outra fonte', 'source_type_id' => $type->id]);
        Livewire::test(ListSources::class)->filterTable('source_type_id', $created->id)
            ->assertCanSeeTableRecords([$source])->assertCanNotSeeTableRecords([$other]);
        $created->update(['name' => 'Tipo renomeado']);
        Livewire::test(ListSources::class)->searchTable('Tipo renomeado')->assertCanSeeTableRecords([$source])->assertCanNotSeeTableRecords([$other]);
    }

    public function test_editor_selects_existing_types_but_cannot_quick_create_or_open_administration(): void
    {
        $type = SourceType::create(['name' => 'Tipo existente']);
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        Livewire::test(CreateSource::class)->assertActionHidden(TestAction::make('createOption')->schemaComponent('source_type_id'))
            ->fillForm(['title' => 'Fonte do Editor', 'source_type_id' => $type->id])->call('create')->assertHasNoFormErrors();
        $this->get('/admin/source-types')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'viewer']));
        $this->get('/admin/source-types')->assertForbidden();
        $this->get('/admin/sources/create')->assertForbidden();
    }

    public function test_all_used_vocabularies_are_protected_by_foreign_keys_and_unused_values_can_be_deleted(): void
    {
        $agent = $this->agent();
        $project = Project::create(['name' => 'Projeto de integridade']);
        $occurrence = Occurrence::create(['project_id' => $project->id, 'occurrence_format_id' => OccurrenceFormat::firstOrFail()->id]);
        $place = Place::create(['name' => 'Lugar de integridade', 'place_type_id' => PlaceType::firstOrFail()->id]);
        $language = Language::firstOrFail();
        $category = Category::firstOrFail();
        $role = Role::firstOrFail();
        $membershipRole = MembershipRole::firstOrFail();
        $linkType = LinkType::firstOrFail();
        $sourceType = SourceType::create(['name' => 'Tipo em uso']);
        $agent->languages()->attach($language);
        $project->categories()->attach($category);
        $participation = Participation::create(['agent_id' => $agent->id, 'occurrence_id' => $occurrence->id]);
        $participation->roles()->attach($role);
        ProjectContribution::create(['agent_id' => $agent->id, 'project_id' => $project->id, 'role_id' => $role->id]);
        Membership::create(['agent_id' => $agent->id, 'membership_role_id' => $membershipRole->id]);
        DB::table('agent_links')->insert(['agent_id' => $agent->id, 'link_type_id' => $linkType->id, 'url' => 'https://example.com']);
        Source::create(['title' => 'Fonte de integridade', 'source_type_id' => $sourceType->id]);
        $records = [$agent->type, $language, $category, $occurrence->format, $place->type, $role, $membershipRole, $linkType, $sourceType];
        foreach ($records as $record) {
            try {
                app(DeleteVocabulary::class)->handle($record, $this->admin);
                $this->fail('Vocabulário em uso não pode ser excluído.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('delete', $e->errors());
            }
            try {
                DB::table($record->getTable())->where('id', $record->id)->delete();
                $this->fail('A FK MySQL deve bloquear a exclusão direta.');
            } catch (QueryException $e) {
                $this->assertSame(1451, $e->errorInfo[1]);
            }
            $unused = $record::create(['name' => 'Valor não utilizado']);
            app(DeleteVocabulary::class)->handle($unused, $this->admin);
            $this->assertNull($record::find($unused->id));
        }
    }

    public function test_quick_role_membership_and_link_types_work_in_relation_managers(): void
    {
        $agent = $this->agent();
        $project = Project::create(['name' => 'Projeto contextual']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        foreach ([
            [MembershipsRelationManager::class, $agent, EditAgent::class, 'membership_role_id', MembershipRole::class, []],
            [ContributionsRelationManager::class, $project, EditProject::class, 'role_id', Role::class, ['agent_id' => $agent->id]],
            [LinksRelationManager::class, $agent, EditAgent::class, 'link_type_id', LinkType::class, ['url' => 'https://example.com']],
            [LinksRelationManager::class, $project, EditProject::class, 'link_type_id', LinkType::class, ['url' => 'https://example.com/projeto']],
            [LinksRelationManager::class, $occurrence, EditOccurrence::class, 'link_type_id', LinkType::class, ['url' => 'https://example.com/ocorrencia']],
            [OccurrencesRelationManager::class, $project, EditProject::class, 'occurrence_format_id', OccurrenceFormat::class, ['name' => 'Ocorrência contextual']],
            [ParticipationsRelationManager::class, $occurrence, EditOccurrence::class, 'roles', Role::class, ['agent_id' => $agent->id]],
            [ParticipationsRelationManager::class, $occurrence, EditOccurrence::class, 'languages', Language::class, ['agent_id' => $agent->id]],
        ] as $index => [$manager, $owner, $page, $field, $model, $data]) {
            $component = Livewire::test($manager, ['ownerRecord' => $owner, 'pageClass' => $page])
                ->mountAction(TestAction::make(CreateAction::class)->table())->fillForm($data + ($manager === LinksRelationManager::class ? [] : ['data_status' => 'draft']))
                ->callAction(TestAction::make('createOption')->schemaComponent($field), ['name' => 'Valor contextual '.$index])
                ->assertHasNoActionErrors();
            $created = $model::where('name', 'Valor contextual '.$index)->firstOrFail();
            $component->assertSchemaStateSet([$field => in_array($field, ['roles', 'languages'], true) ? [$created->id] : $created->id])
                ->callMountedAction()->assertHasNoActionErrors();
        }
    }

    public function test_nested_agent_and_place_type_creation_preserves_every_parent_form(): void
    {
        $project = Project::create(['name' => 'Projeto de formulários aninhados']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $component = Livewire::test(ParticipationsRelationManager::class, ['ownerRecord' => $occurrence, 'pageClass' => EditOccurrence::class])
            ->mountAction(TestAction::make(CreateAction::class)->table())
            ->fillForm(['credit_name' => 'Crédito preservado', 'data_status' => 'draft'])
            ->mountAction(TestAction::make('createOption')->schemaComponent('agent_id'))
            ->fillForm(['display_name' => 'Agente aninhado fictício'])
            ->callAction(TestAction::make('createOption')->schemaComponent('agent_type_id'), ['name' => 'Tipo de agente aninhado'])
            ->assertHasNoActionErrors();
        $type = AgentType::where('name', 'Tipo de agente aninhado')->firstOrFail();
        $component->assertSchemaStateSet(['display_name' => 'Agente aninhado fictício', 'agent_type_id' => $type->id])
            ->callMountedAction()->assertHasNoActionErrors();
        $agent = Agent::where('display_name', 'Agente aninhado fictício')->firstOrFail();
        $component->assertSchemaStateSet(['agent_id' => $agent->id, 'credit_name' => 'Crédito preservado'])
            ->callMountedAction()->assertHasNoActionErrors();
        $this->assertDatabaseHas('participations', ['agent_id' => $agent->id, 'credit_name' => 'Crédito preservado']);

        $component = Livewire::test(CreateOccurrence::class)->fillForm(['project_id' => $project->id, 'name' => 'Ocorrência preservada'])
            ->mountAction(TestAction::make('createOption')->schemaComponent('places'))
            ->fillForm(['name' => 'Lugar aninhado fictício', 'city' => 'Cidade preservada'])
            ->callAction(TestAction::make('createOption')->schemaComponent('place_type_id'), ['name' => 'Tipo de lugar aninhado'])
            ->assertHasNoActionErrors();
        $placeType = PlaceType::where('name', 'Tipo de lugar aninhado')->firstOrFail();
        $component->assertSchemaStateSet(['name' => 'Lugar aninhado fictício', 'city' => 'Cidade preservada', 'place_type_id' => $placeType->id])
            ->callMountedAction()->assertHasNoActionErrors();
        $place = Place::where('name', 'Lugar aninhado fictício')->firstOrFail();
        $component->assertSchemaStateSet(['project_id' => $project->id, 'name' => 'Ocorrência preservada', 'places' => [$place->id]])
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame($placeType->id, $place->place_type_id);
    }

    public function test_invalid_type_is_validated_and_legacy_source_text_cannot_be_mass_assigned(): void
    {
        Livewire::test(CreateSource::class)->fillForm(['title' => 'Fonte inválida', 'source_type_id' => 'STP-01M50GJCMPGSZQK1MGEF7J1265'])
            ->call('create')->assertHasFormErrors(['source_type_id']);
        $this->assertDatabaseMissing('sources', ['title' => 'Fonte inválida']);
        $source = Source::create(['title' => 'Fonte com texto original protegido']);
        DB::table('sources')->where('id', $source->id)->update(['source_type' => '  Texto original  ']);
        $source->refresh()->fill(['source_type' => 'Texto substituído'])->save();
        $this->assertSame('  Texto original  ', $source->refresh()->getRawOriginal('source_type'));
    }
}
