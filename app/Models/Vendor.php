<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    use HasFactory;

    protected $table = 'vendor';
    protected $primaryKey = 'id_vendor';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'nama_vendor',
        'alamat',
        'nama_kontak',
        'nomor_telepon',
        'email',
    ];

    public function penawaranVendor()
    {
        return $this->hasMany(PenawaranVendor::class, 'id_vendor', 'id_vendor');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class, 'id_vendor', 'id_vendor');
    }
}
