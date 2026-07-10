<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function auditTasks(): HasMany
    {
        return $this->hasMany(AuditTask::class);
    }

    public function auditConfig(): HasMany
    {
        return $this->hasMany(AuditConfig::class);
    }
}
