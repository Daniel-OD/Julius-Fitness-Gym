<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use Database\Factories\LeaveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'user_id',
    'type',
    'start_date',
    'end_date',
    'days',
    'status',
    'reason',
    'approved_by',
    'approved_at',
])]
class Leave extends Model
{
    /** @use HasFactory<LeaveFactory> */
    use HasFactory, SoftDeletes;

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'type' => LeaveType::class,
        'status' => LeaveStatus::class,
        'approved_at' => 'datetime',
    ];

    /**
     * Nobody approves their own leave, nor reshapes it once approved. Enforced
     * here as well as in the panel because super admins bypass policies.
     */
    protected static function booted(): void
    {
        static::saving(function (Leave $leave): void {
            if ($leave->status === LeaveStatus::Approved
                && $leave->isOwnedByCurrentUser()
                && $leave->isDirty(['status', 'user_id', 'type', 'start_date', 'end_date', 'days'])) {
                throw ValidationException::withMessages([
                    'status' => [__('app.hr.errors.own_leave_approval')],
                ]);
            }
        });
    }

    public function isOwnedByCurrentUser(): bool
    {
        $actorId = Auth::guard('web')->id();

        return $actorId !== null && (int) $this->user_id === (int) $actorId;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function coversDate(Carbon $date): bool
    {
        if ($this->status !== LeaveStatus::Approved) {
            return false;
        }

        return $date->betweenIncluded($this->start_date, $this->end_date);
    }
}
