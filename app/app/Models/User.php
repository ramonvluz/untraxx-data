<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_LABELS = ['admin' => 'Administrador', 'editor' => 'Editor', 'viewer' => 'Leitor'];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && in_array($this->role, ['admin', 'editor', 'viewer'], true);
    }

    public function canEditData(): bool
    {
        return $this->is_active && in_array($this->role, ['admin', 'editor'], true);
    }

    public function isAdmin(): bool
    {
        return $this->is_active && $this->role === 'admin';
    }

    public function save(array $options = [])
    {
        if (! $this->exists || ! $this->isDirty(['role', 'is_active'])) {
            return parent::save($options);
        }

        return DB::transaction(function () use ($options) {
            if ($this->role !== 'admin' || ! $this->is_active) {
                $this->protectLastAdmin($this->isDirty('is_active') ? 'is_active' : 'role');
            }

            return parent::save($options);
        });
    }

    public function delete()
    {
        return DB::transaction(function () {
            $this->protectLastAdmin('delete');

            return parent::delete();
        });
    }

    private function protectLastAdmin(string $field): void
    {
        $admins = static::query()->where('role', 'admin')->where('is_active', true)
            ->orderBy('id')->lockForUpdate()->pluck('id');

        if ($admins->count() === 1 && $admins->contains($this->getKey())) {
            throw ValidationException::withMessages([
                $field => 'Mantenha pelo menos um administrador ativo. Cadastre outro administrador antes desta alteração.',
            ]);
        }
    }

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if (! in_array($user->role, ['admin', 'editor', 'viewer'], true)) {
                throw ValidationException::withMessages(['role' => 'Papel de usuário inválido.']);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
