<?php

namespace App\Models;

use App\Models\AssetAssignment;
use App\Models\Leave;
use App\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'display_id',
        'name',
        'email',
        'department',
        'designation',
        'salary',
        'joining_date',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'salary'       => 'decimal:2',
    ];

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function assetAssignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    protected static function booted(): void
    {
        static::deleting(function (Employee $employee) {
            $employee->leaves()->each(fn($leave) => $leave->delete());
        });
    }
}
