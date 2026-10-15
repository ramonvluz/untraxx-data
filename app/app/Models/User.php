<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
