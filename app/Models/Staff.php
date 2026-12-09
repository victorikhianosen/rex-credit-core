<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
// use App\Scopes\CompanyScope;

class Staff extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;
    use SoftDeletes;
    protected $table = "staffs";
    protected $guarded = [];
    protected $casts = [
        // Integers
        'company_id' => 'integer',
        'branch_id'  => 'integer',
        'role_id'    => 'integer',
        'user_id'    => 'integer',

        // Dates
        'deleted_at' => 'datetime',
        'dob'        => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',

        // Other
        'id' => 'int',
    ];


    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * The `role_permissions` pivot table (via Role::permissions()) is the
     * single source of truth for grants — matched against Permission.id,
     * .value, or .name. The old `roles.permissions` raw column ('all' /
     * 'manager' / an ad-hoc JSON array) that used to short-circuit this for
     * a handful of roles with no relational record of what was actually
     * granted is gone; those roles were migrated to real pivot rows and the
     * column is no longer read.
     *
     * One deliberate exception: a role literally named "Super Admin" (any
     * casing) always passes, full stop — added after a route gained a brand
     * new permission slug that no role had yet, silently locking every
     * account (including the actual super-admin's) out of /admin/index in
     * production. New route-gated slugs are auto-discovered into the
     * `permissions` table by PermissionCatalogService::reconcile() but are
     * never auto-granted to anyone, so "Super Admin" would otherwise need
     * its role-permissions checkboxes revisited every time a new
     * `permission:` middleware slug ships. Every other role still needs
     * every permission actually attached as a real pivot row — this bypass
     * is scoped to that one role name, not a blanket escape hatch.
     */
    public function hasPermission($permissionName)
    {
        if (!$this->role) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        $query = $this->role->permissions();
        if (is_numeric($permissionName)) {
            return $query->where('permissions.id', (int) $permissionName)->exists();
        }

        // Grouped: an ungrouped orWhere would read "(this role AND value = X) OR
        // name = X" and match a permission held by ANY role.
        return $query->where(function ($q) use ($permissionName) {
            $q->where('permissions.value', $permissionName)
                ->orWhere('permissions.name', $permissionName);
        })->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role && strcasecmp(trim($this->role->role_name), 'Super Admin') === 0;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function getNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function transactions()
    {
        return $this->hasMany(SavingsTransaction::class,  'staff_id');
    }

    public function savings()
    {
        return $this->hasOne(Savings::class,  'staff_id');
    }

    public function name()
    {
        if ($this->first_name && $this->last_name) return $this->first_name . ' ' . $this->last_name;
        else return 'N/A';
    }
}
