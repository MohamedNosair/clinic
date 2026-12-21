<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AppointmentStatusController extends Controller
{
    public function __invoke(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
        ]);

        $next = AppointmentStatus::from($validated['status']);

        if (! $appointment->status->canMoveTo($next)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'لا يمكن تغيير حالة هذا الموعد.']);

            return back();
        }

        $now = now();

        $appointment->status = $next;
        match ($next) {
            AppointmentStatus::CheckedIn => $appointment->checked_in_at = $now,
            AppointmentStatus::InProgress => $appointment->started_at = $now,
            AppointmentStatus::Completed => $appointment->completed_at = $now,
            default => null,
        };
        $appointment->save();

        $appointment->loadMissing('patient:id,name');

        $message = match ($next) {
            AppointmentStatus::CheckedIn => 'تم تسجيل وصول '.$appointment->patient->name,
            AppointmentStatus::InProgress => 'تم إدخال '.$appointment->patient->name.' للكشف',
            AppointmentStatus::Completed => 'تم إنهاء كشف '.$appointment->patient->name,
            AppointmentStatus::Cancelled => 'تم إلغاء الموعد',
            AppointmentStatus::NoShow => 'تم تسجيل عدم الحضور',
            default => 'تم التحديث',
        };

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
