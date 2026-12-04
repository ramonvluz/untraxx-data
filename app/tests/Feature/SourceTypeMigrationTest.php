<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SourceTypeMigrationTest extends TestCase
{
    private object $migration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);
        $this->migration = require database_path('migrations/2026_12_02_000001_create_source_types.php');
        $this->migration->down();
    }

    protected function tearDown(): void
    {
        try {
            $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);
            RefreshDatabaseState::$migrated = false;
        } finally {
            parent::tearDown();
        }
    }

    private function source(?string $type): string
    {
        $id = 'SRC-'.Str::ulid();
        DB::table('sources')->insert([
            'id' => $id, 'title' => 'Documento fictício', 'source_type' => $type,
            'notes' => 'Nota preservada', 'created_at' => '2020-01-02 12:00:00', 'updated_at' => '2021-02-03 13:00:00',
        ]);

        return $id;
    }

    private function originalRows(): array
    {
        return DB::table('sources')->orderBy('id')->get()->map(function ($row): array {
            $row = (array) $row;
            unset($row['source_type_id']);

            return $row;
        })->all();
    }

    public function test_backfill_preserves_raw_values_ids_dates_and_distinct_meanings(): void
    {
        $blank = [$this->source(null), $this->source(''), $this->source(" \t ")];
        $first = $this->source('  Cartaz  ');
        $second = $this->source('CARTAZ');
        $third = $this->source("Cartaz\u{00A0}de  show");
        $fourth = $this->source('cartaz de show');
        $this->source('Som');
        $this->source('Som ao vivo');
        $author = User::factory()->create();
        DB::table('sources')->where('id', $first)->update(['created_by' => $author->id, 'updated_by' => $author->id, 'updated_at' => '2021-02-03 13:00:00']);
        $agentTypeId = 'ATP-'.Str::ulid();
        $agentId = 'AGT-'.Str::ulid();
        DB::table('agent_types')->insert(['id' => $agentTypeId, 'name' => 'Tipo fictício']);
        DB::table('agents')->insert(['id' => $agentId, 'display_name' => 'Alvo fictício', 'agent_type_id' => $agentTypeId]);
        DB::table('source_references')->insert(['source_id' => $first, 'sourceable_type' => 'agent', 'sourceable_id' => $agentId, 'note' => 'Proveniência preservada', 'created_at' => '2020-03-04 15:00:00', 'created_by' => $author->id]);
        $references = DB::table('source_references')->get()->map(fn ($row) => (array) $row)->all();
        $before = $this->originalRows();

        $this->migration->up();
        $this->assertSame($references, DB::table('source_references')->get()->map(fn ($row) => (array) $row)->all());

        $this->assertSame($before, $this->originalRows());
        $this->assertSame(4, DB::table('source_types')->count());
        $this->assertSame(DB::table('sources')->where('id', $first)->value('source_type_id'), DB::table('sources')->where('id', $second)->value('source_type_id'));
        $this->assertSame(DB::table('sources')->where('id', $third)->value('source_type_id'), DB::table('sources')->where('id', $fourth)->value('source_type_id'));
        $this->assertSame(0, DB::table('sources')->whereIn('id', $blank)->whereNotNull('source_type_id')->count());
        foreach (DB::table('source_types')->pluck('id') as $id) {
            $this->assertMatchesRegularExpression('/^STP-[0-9A-HJKMNP-TV-Z]{26}$/', $id);
        }
        $ids = DB::table('source_types')->orderBy('id')->pluck('name', 'id')->all();
        $this->migration->up();
        $this->assertSame($ids, DB::table('source_types')->orderBy('id')->pluck('name', 'id')->all());
    }

    public function test_ambiguous_collation_collision_stops_before_ddl_without_merging(): void
    {
        $this->source('Avó');
        $this->source('Avô');
        $before = $this->originalRows();
        try {
            $this->migration->up();
            $this->fail('A colisão semântica deveria exigir revisão.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('distintos colidem', $e->getMessage());
        }
        $this->assertFalse(Schema::hasTable('source_types'));
        $this->assertFalse(Schema::hasColumn('sources', 'source_type_id'));
        $this->assertSame($before, $this->originalRows());
    }

    public function test_backfill_rolls_back_all_data_on_failure_and_can_be_retried(): void
    {
        $this->source('Cartaz');
        $this->source('Entrevista');
        $before = $this->originalRows();
        $fail = true;
        $updates = 0;
        DB::listen(function (QueryExecuted $query) use (&$fail, &$updates): void {
            if ($fail && str_starts_with($query->sql, 'update `sources`') && ++$updates === 2) {
                throw new RuntimeException('Falha simulada no backfill.');
            }
        });
        try {
            $this->migration->up();
            $this->fail('A falha deveria interromper o preenchimento.');
        } catch (RuntimeException $e) {
            $this->assertSame('Falha simulada no backfill.', $e->getMessage());
        } finally {
            $fail = false;
        }
        $this->assertSame(0, DB::table('source_types')->count());
        $this->assertSame(0, DB::table('sources')->whereNotNull('source_type_id')->count());
        $this->assertSame($before, $this->originalRows());
        $this->migration->up();
        $this->assertSame(2, DB::table('source_types')->count());
        $this->assertSame(2, DB::table('sources')->whereNotNull('source_type_id')->count());
    }

    public function test_rollback_restores_legacy_schema_and_verbatim_values(): void
    {
        $this->source('  Cartaz ');
        $this->source('CARTAZ');
        $this->source(null);
        $before = $this->originalRows();
        $this->migration->up();
        $this->migration->down();
        $this->assertFalse(Schema::hasTable('source_types'));
        $this->assertFalse(Schema::hasColumn('sources', 'source_type_id'));
        $this->assertSame($before, $this->originalRows());
    }

    public function test_rollback_refuses_to_discard_new_vocabulary_values(): void
    {
        $this->source('Cartaz');
        $this->migration->up();
        DB::table('source_types')->insert(['id' => 'STP-'.Str::ulid(), 'name' => 'Entrevista nova']);
        try {
            $this->migration->down();
            $this->fail('A reversão não deve apagar novos vocabulários.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Reversão bloqueada', $e->getMessage());
        }
        $this->assertSame(2, DB::table('source_types')->count());
        $this->assertTrue(Schema::hasColumn('sources', 'source_type_id'));
    }
}
