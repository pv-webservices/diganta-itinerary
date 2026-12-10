<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'code', 'password', 'is_admin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /** Two-letter code used in quote numbers: set by the admin, else from the name (Yogesh Kumar -> YK, Ajay -> AJ). */
    public function initials(): string
    {
        if (filled($this->code)) {
            return strtoupper($this->code);
        }

        return static::initialsFor((string) $this->name);
    }

    public static function initialsFor(string $name): string
    {
        $name = trim(preg_replace('/^(mr|mrs|ms|miss|dr)\.?\s+/i', '', trim($name)));
        $words = preg_split('/\s+/', preg_replace('/[^\pL\s]/u', '', $name), -1, PREG_SPLIT_NO_EMPTY);
        if (! $words) {
            return 'XX';
        }
        $code = count($words) > 1
            ? mb_substr($words[0], 0, 1).mb_substr(end($words), 0, 1)
            : mb_substr($words[0], 0, 2);

        return mb_strtoupper(str_pad($code, 2, 'X'));
    }

    /** Every staff account can sign in; only admins edit the content library and users. */
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
