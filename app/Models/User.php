<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** Laravel timestamps disabled */
    public $timestamps = false;

    /** Table name for the ERD-compliant users. */
    protected $table = 'pengguna';

    /** Primary key column as per ERD. */
    protected $primaryKey = 'id_pengguna';

    /** Mass assignable attributes. */
    protected $fillable = [
        'nama',
        'username',
        'password',
        'role',
        'status',
    ];

    /** Hidden attributes. */
    protected $hidden = [
        'password',
    ];

    /** Attribute casting. */
    protected $casts = [
        'status' => 'boolean',
        'role' => UserRole::class,
        'password' => 'hashed',
    ];

    public function setUsernameAttribute(?string $value): void
    {
        $this->attributes['username'] = $value === null ? null : strtolower(trim($value));
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        $current = $this->role?->value;
        if ($current === null) return false;
        foreach ($roles as $role) {
            $expected = $role instanceof UserRole ? $role->value : $role;
            if ($current === $expected) return true;
        }
        return false;
    }

    public function homeRouteName(): string
    {
        return ($this->role ?? UserRole::ADMIN)->homeRouteName();
    }

    public function transaksiPengadaan()
    {
        return $this->hasMany(TransaksiPengadaan::class, 'id_pengguna', 'id_pengguna');
    }

    public function hasOperationalRelations(): bool
    {
        return $this->transaksiPengadaan()->exists()
            || Kontrak::where('id_pengguna', $this->id_pengguna)->exists()
            || PurchaseOrder::where('id_pengguna', $this->id_pengguna)->exists()
            || PenerimaanBarang::where('id_pengguna', $this->id_pengguna)->exists()
            || Ketidaksesuaian::where('id_pengguna', $this->id_pengguna)->exists()
            || TindakLanjut::where('id_pengguna', $this->id_pengguna)->exists();
    }
}
