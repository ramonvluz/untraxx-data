<?php

namespace Tests\Feature;

use App\Actions\AttachSourceReference;
use App\Actions\HardDeleteRecord;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Language;
use App\Models\Membership;
use App\Models\MembershipRole;
use App\Models\Occurrence;
use App\Models\Participation;
use App\Models\Place;
use App\Models\Project;
use App\Models\ProjectContribution;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DomainIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VocabularySeeder::class);
    }

    private function agent(): Agent
    {
        return Agent::create([
            'display_name' => 'Agente Fictício',
            'agent_type_id' => AgentType::where('name', 'Pessoa')->valueOrFail('id'),
        ]);
    }

    public function test_seeds_have_stable_ids_and_do_not_overwrite_renames(): void
    {
        $before = AgentType::pluck('name', 'id')->all();
        $id = AgentType::where('name', 'Pessoa')->valueOrFail('id');
        AgentType::whereKey($id)->update(['name' => 'Pessoa de teste']);

        $this->seed(VocabularySeeder::class);

        $this->assertSame(5, AgentType::count());
        $this->assertSame('Pessoa de teste', AgentType::findOrFail($id)->name);
        $this->assertSame(array_keys($before), AgentType::pluck('name', 'id')->keys()->all());
        $this->assertMatchesRegularExpression('/^ATP-[0-9A-HJKMNP-TV-Z]{26}$/', $id);
        $this->assertSame(69, collect([
            'agent_types', 'languages', 'membership_roles', 'categories',
            'roles', 'occurrence_formats', 'link_types', 'place_types',
        ])->sum(fn ($table) => DB::table($table)->count()));
    }

    public function test_participations_are_distinct_from_other_relations_and_who_crosses_is_derived(): void
    {
        $agent = $this->agent();
        $other = $this->agent();
        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);

        Membership::create([
            'agent_id' => $other->id,
            'membership_role_id' => MembershipRole::where('name', 'Residente')->valueOrFail('id'),
        ]);
        ProjectContribution::create(['project_id' => $project->id, 'agent_id' => $other->id]);

        $first = Participation::create(['occurrence_id' => $occurrence->id, 'agent_id' => $agent->id]);
        Participation::create(['occurrence_id' => $occurrence->id, 'agent_id' => $agent->id]);
        $language = Language::where('name', 'Música')->firstOrFail();
        $first->languages()->attach($language);

        $this->assertSame(2, Participation::count());
        $this->assertSame([$agent->id], Agent::whoCrosses()->pluck('id')->all());
        $this->assertSame(1, Membership::count());
        $this->assertSame(1, ProjectContribution::count());
        $this->assertSame(1, DB::table('participation_languages')->count());
        $this->assertSame('draft', $first->refresh()->data_status);
    }

    public function test_fk_restrict_and_pivot_uniqueness_are_enforced_in_mysql(): void
    {
        $agent = $this->agent();
        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        Participation::create(['occurrence_id' => $occurrence->id, 'agent_id' => $agent->id]);

        try {
            DB::table('agents')->where('id', $agent->id)->delete();
            $this->fail('A FK deveria bloquear a exclusão.');
        } catch (QueryException) {
            $this->assertDatabaseHas('agents', ['id' => $agent->id]);
        }

        $language = Language::firstOrFail();
        $agent->languages()->attach($language);
        $this->expectException(QueryException::class);
        $agent->languages()->attach($language);
    }

    public function test_source_reference_blocks_hard_delete_and_uses_closed_morph_alias(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $agent = $this->agent();
        $source = Source::create(['title' => 'Documento fictício', 'notes' => 'Ano conhecido: 2001']);
        $reference = app(AttachSourceReference::class)->handle($source, $agent, 'Citação fictícia');

        $this->assertSame('agent', $reference->sourceable_type);
        $this->assertSame($agent->id, $reference->sourceable_id);
        $this->assertNull($source->source_date);

        try {
            app(HardDeleteRecord::class)->handle($agent, $admin);
            $this->fail('A referência deveria bloquear a exclusão.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('agents', ['id' => $agent->id]);
        }
    }

    public function test_only_admin_can_hard_delete_and_historical_links_block_it(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $admin = User::factory()->create(['role' => 'admin']);
        $agent = $this->agent();

        $this->actingAs($editor);
        try {
            app(HardDeleteRecord::class)->handle($agent, $editor);
            $this->fail('Editor não pode excluir fisicamente.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('agents', ['id' => $agent->id]);
        }

        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        Participation::create(['occurrence_id' => $occurrence->id, 'agent_id' => $agent->id]);
        $this->actingAs($admin);
        $this->expectException(ValidationException::class);
        app(HardDeleteRecord::class)->handle($agent, $admin);
    }

    public function test_place_remains_when_used_by_an_occurrence(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $place = Place::create(['name' => 'Lugar Fictício']);
        $project = Project::create(['name' => 'Projeto Fictício']);
        $occurrence = Occurrence::create(['project_id' => $project->id]);
        $occurrence->places()->attach($place);

        $this->expectException(ValidationException::class);
        app(HardDeleteRecord::class)->handle($place, $admin);
    }
}
