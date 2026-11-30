<?php

namespace App\Models;

use Database\Factories\PeranFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Peran extends Model
{
    /** @use HasFactory<PeranFactory> */
    use HasFactory;

    protected $table = 'peran';

    protected $fillable = [
        'kode',
        'nama',
    ];

    /**
     * Relasi ke pengguna yang memiliki peran ini.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'peran_user', 'peran_id', 'user_id');
    }
}
