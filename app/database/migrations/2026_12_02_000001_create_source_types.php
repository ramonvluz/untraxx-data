<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Preflight before MySQL DDL, which cannot be rolled back with the data.
        $names = [];
        foreach (DB::table('sources')->orderBy('id')->pluck('source_type') as $value) {
            $name = $this->normalize($value);
            if ($name !== '') {
                $names[$this->key($name)] ??= $name;
            }
        }
        $collation = DB::connection()->getConfig('collation');
        if (! is_string($collation) || ! preg_match('/^[a-z0-9_]+$/i', $collation)) {
            throw new RuntimeException('Defina a collation MySQL antes de migrar os tipos de fonte.');
        }
        $values = array_values($names);
        foreach ($values as $i => $name) {
            foreach (array_slice($values, $i + 1) as $other) {
                $same = DB::selectOne(
                    "SELECT CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE $collation = CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE $collation AS same_name",
                    [$name, $other],
                )->same_name;
                if ($same) {
                    throw new RuntimeException("Tipos de fonte distintos colidem na comparação do MySQL: [$name] e [$other]. Revise os valores antes de migrar; nenhum texto original foi alterado.");
                }
            }
        }

        // These guards allow retry after interrupted MySQL DDL/backfill.
        if (! Schema::hasTable('source_types')) {
            Schema::create('source_types', function (Blueprint $table): void {
                $table->string('id', 30)->primary();
                $table->string('name', 160)->unique();
            });
        }
        if (! Schema::hasColumn('sources', 'source_type_id')) {
            Schema::table('sources', function (Blueprint $table): void {
                $table->string('source_type_id', 30)->nullable()->after('source_type');
                $table->foreign('source_type_id')->references('id')->on('source_types')->restrictOnDelete()->restrictOnUpdate();
            });
        }

        DB::transaction(function () use ($names): void {
            $sources = DB::table('sources')->orderBy('id')->lockForUpdate()->get(['id', 'source_type', 'source_type_id', 'updated_at']);
            $types = DB::table('source_types')->get()->keyBy(fn ($type): string => $this->key($type->name));
            foreach ($sources as $source) {
                $key = $this->key($source->source_type);
                if ($key === '' || $source->source_type_id !== null) {
                    continue;
                }
                if (! isset($names[$key])) {
                    throw new RuntimeException('Os tipos de fonte mudaram durante a migração. Execute novamente em janela de manutenção.');
                }
                if (! $types->has($key)) {
                    $type = (object) ['id' => 'STP-'.Str::ulid(), 'name' => $names[$key]];
                    DB::table('source_types')->insert((array) $type);
                    $types->put($key, $type);
                }
                // Keep source_type verbatim; do not change timestamps, authorship or references.
                DB::table('sources')->where('id', $source->id)->update(['source_type_id' => $types->get($key)->id, 'updated_at' => $source->updated_at]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('source_types')) {
            $legacyKeys = DB::table('sources')->pluck('source_type')->map(fn ($value): string => $this->key($value))->all();
            foreach (DB::table('source_types')->get() as $type) {
                if (! in_array($this->key($type->name), $legacyKeys, true)) {
                    throw new RuntimeException('Reversão bloqueada: há tipos de fonte novos ou renomeados. Preserve-os em backup e planeje a reversão explicitamente.');
                }
            }
            if (Schema::hasColumn('sources', 'source_type_id')) {
                foreach (DB::table('sources')->leftJoin('source_types', 'source_types.id', '=', 'sources.source_type_id')
                    ->whereNotNull('sources.source_type_id')->get(['sources.source_type', 'source_types.name']) as $row) {
                    if ($this->key($row->source_type) !== $this->key($row->name)) {
                        throw new RuntimeException('Reversão bloqueada: escolhas de tipo posteriores à migração não podem ser descartadas.');
                    }
                }
                Schema::table('sources', function (Blueprint $table): void {
                    $table->dropForeign(['source_type_id']);
                    $table->dropColumn('source_type_id');
                });
            }
            Schema::drop('source_types');
        }
    }

    private function normalize(?string $value): string
    {
        $value = Str::squish($value ?? '');
        $normalized = Normalizer::normalize($value, Normalizer::FORM_C);

        return $normalized === false ? $value : $normalized;
    }

    private function key(?string $value): string
    {
        return mb_strtolower($this->normalize($value), 'UTF-8');
    }
};
