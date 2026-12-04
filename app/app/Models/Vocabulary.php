<?php

namespace App\Models;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

abstract class Vocabulary extends CanonicalModel
{
    public $timestamps = false;

    public static function normalizeName(?string $name): string
    {
        $name = Str::squish($name ?? '');
        $normalized = \Normalizer::normalize($name, \Normalizer::FORM_C);

        return $normalized === false ? $name : $normalized;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['name'] = self::normalizeName($value);
    }

    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (self $record): void {
            Validator::make(['name' => $record->name], [
                'name' => ['required', 'string', 'max:160',
                    Rule::unique($record->getTable(), 'name')->ignore($record->exists ? $record->getKey() : null)],
            ], ['name.unique' => 'Já existe um valor com este nome. Selecione o cadastro existente.'])->validate();
        });
    }
}
