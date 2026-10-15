<?php

namespace Tests\Feature;

use App\Actions\AttachSourceReference;
use App\Actions\HardDeleteRecord;
use App\Models\Agent;
use App\Models\AgentType;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\VocabularySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SourceReferenceLockTest extends TestCase
{
    public function test_attach_and_delete_contend_for_the_same_target_row_lock(): void
    {
        // Duas conexões reais ao MySQL: RefreshDatabase manteria os dados invisíveis
        // para a segunda conexão dentro de sua transação de teste.
        Artisan::call('migrate:fresh', ['--force' => true]);
        $this->seed(VocabularySeeder::class);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $agent = Agent::create(['display_name' => 'Agente de teste', 'agent_type_id' => AgentType::firstOrFail()->id]);
        $source = Source::create(['title' => 'Fonte de teste']);

        config(['database.connections.lock_holder' => config('database.connections.mysql')]);
        $holder = DB::connection('lock_holder');
        DB::statement('SET SESSION innodb_lock_wait_timeout = 1');

        try {
            $holder->beginTransaction();
            $holder->table('agents')->where('id', $agent->id)->lockForUpdate()->first();

            try {
                app(AttachSourceReference::class)->handle($source, $agent);
                $this->fail('O vínculo deveria aguardar a trava do alvo.');
            } catch (QueryException $exception) {
                $this->assertSame(1205, $exception->errorInfo[1]);
            }

            try {
                app(HardDeleteRecord::class)->handle($agent, $admin);
                $this->fail('A exclusão deveria aguardar a mesma trava.');
            } catch (QueryException $exception) {
                $this->assertSame(1205, $exception->errorInfo[1]);
            }
        } finally {
            $holder->rollBack();
            DB::disconnect('lock_holder');
            DB::statement('SET SESSION innodb_lock_wait_timeout = 50');
        }

        app(AttachSourceReference::class)->handle($source, $agent);
        $this->expectException(ValidationException::class);
        app(HardDeleteRecord::class)->handle($agent, $admin);
    }
}
