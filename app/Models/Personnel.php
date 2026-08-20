<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

class Personnel extends Model {
    use \App\Models\Concerns\OnMainStore;

    protected $table = 'personnel';
    protected $guarded = [];
    protected $casts = [
        'birth_date' => 'date', 'marriage_date' => 'date',
        'hire_date' => 'date', 'termination_date' => 'date',
        'has_no_children' => 'boolean', 'is_local' => 'boolean',
        'has_dependent_children' => 'boolean',
        'last_seen_at' => 'datetime',
        'medical_expire_date' => 'date',
    ];

    public function department() { return $this->belongsTo(Department::class); }
    public function jobTitle() { return $this->belongsTo(JobTitle::class); }
    public function dependents() { return $this->hasMany(PersonnelDependent::class); }
    public function spouse() { return $this->hasOne(PersonnelDependent::class)->where('relation', 'spouse'); }
    public function children() { return $this->hasMany(PersonnelDependent::class)->where('relation', 'child'); }
    public function insuranceHistories() { return $this->hasMany(InsuranceHistory::class); }
    public function shiftAssignments() { return $this->hasMany(ShiftAssignment::class); }
    public function attendance() { return $this->hasMany(AttendanceRecord::class); }
    public function payslips() { return $this->hasMany(Payslip::class); }
    /** (v5.23) سایر سطوح مزدی — مزایای اختصاصی ماهانه این پرسنل */
    public function allowances() { return $this->hasMany(PersonnelAllowance::class)->orderByDesc('active')->orderBy('id'); }
    public function leaveRequests() { return $this->hasMany(LeaveRequest::class); }
    public function botRegistrations() { return $this->hasMany(BotRegistration::class); }
    public function contracts() { return $this->hasMany(Contract::class); }
    public function employmentRecords() { return $this->hasMany(EmploymentRecord::class)->orderByDesc('start_date'); }

    public function getFullNameAttribute(): string { return $this->first_name . ' ' . $this->last_name; }

    public function currentShift(): ?ShiftAssignment {
        return $this->shiftAssignments()->whereNull('end_date')->orWhere(function($q){
            $q->where('end_date', '>=', now());
        })->latest('start_date')->first();
    }

    public function jdate($field): ?string {
        return $this->$field ? Jalalian::fromDateTime($this->$field)->format('Y/m/d') : null;
    }

    public static function maritalLabel(?string $s): string {
        return ['single'=>'مجرد','married'=>'متاهل','divorced'=>'جدا شده','widowed'=>'همسر فوت شده'][$s] ?? '-';
    }
}
