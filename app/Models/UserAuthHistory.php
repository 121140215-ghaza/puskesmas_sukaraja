<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserAuthHistory extends Model
{
    use HasFactory;
    
    protected $table = 'user_auth_histories';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'id_pengguna',
        'event',
        'logged_at',
        'ip_address',
        'user_agent',
    ];

    public function user() {
        return $this->belongsTo(\App\Models\User::class, 'id_pengguna', 'id_pengguna');
      }
      
}
