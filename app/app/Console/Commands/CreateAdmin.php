<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'untraxx:create-admin';

    protected $description = 'Cria uma conta Admin inicial sem senha versionada';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nome'));
        $email = trim((string) $this->ask('E-mail'));
        $password = (string) $this->secret('Senha');

        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->info('Admin criado.');

        return self::SUCCESS;
    }
}
