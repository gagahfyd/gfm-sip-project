<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Klien extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'klien';

    /**
     * The primary key associated with the table.
     */
    protected $primaryKey = 'id_klien';

    /**
     * Indicates if the IDs are auto-incrementing.
     */
    public $incrementing = true;

    /**
     * The data type of the auto-incrementing ID.
     */
    protected $keyType = 'int';

    /**
     * Disable timestamps as the table has no created_at/updated_at columns.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'nama_perusahaan',
        'alamat',
        'nama_kontak',
        'nomor_telepon',
        'email',
    ];

    public function transaksi()
    {
        return $this->hasMany(TransaksiPengadaan::class, 'id_klien', 'id_klien');
    }
}
