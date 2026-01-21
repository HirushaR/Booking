<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use HasUuids;

    /**
     * Indicates if the model's ID is auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The data type of the auto-incrementing ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'timezone',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the staff members for the tenant.
     */
    public function staff()
    {
        return $this->hasMany(Staff::class);
    }

    /**
     * Get the services for the tenant.
     */
    public function services()
    {
        return $this->hasMany(Service::class);
    }

    /**
     * Get the customers for the tenant.
     */
    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * Get the appointments for the tenant.
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
