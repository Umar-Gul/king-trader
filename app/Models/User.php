<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** Permission keys staff users can be granted. Admins always have all of them. */
    public const PERMISSIONS = [
        'products'  => 'Products & categories',
        'inventory' => 'Inventory & stock adjustments',
        'suppliers' => 'Suppliers',
        'customers' => 'Customers',
        'purchases' => 'Purchases',
        'sales'     => 'Wholesale sales',
        'payments'  => 'Receipts & payments',
        'returns'   => 'Returns',
        'reports'   => 'Reports',
    ];

    protected $fillable = [
        'name', 'email', 'password', 'role', 'permissions', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasPermission(string $permission): bool
    {
        return $this->isAdmin() || in_array($permission, $this->permissions ?? [], true);
    }
}
