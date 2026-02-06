<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'nik',
        'email',
        'password',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'no_telepon',
        'foto_profil'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function surat()
    {
        return $this->hasMany(Surat::class);
    }
}