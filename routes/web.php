<?php

use App\Http\Controllers\AccountsController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentStatusController;
use App\Http\Controllers\ClinicController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Admin → clinics list; manager → whole clinic; doctor → own day.
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('accounts', AccountsController::class)->name('accounts.index');

    // Inside a clinic (manager or doctor). Every query is scoped to the
    // clinic, and to the doctor's own rows for a doctor.
    Route::middleware('can:clinic')->group(function () {
        Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::post('appointments', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::put('appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
        Route::patch('appointments/{appointment}/status', AppointmentStatusController::class)->name('appointments.status');

        Route::get('patients/lookup', [PatientController::class, 'lookup'])->name('patients.lookup');
        Route::get('patients', [PatientController::class, 'index'])->name('patients.index');
        Route::post('patients', [PatientController::class, 'store'])->name('patients.store');
        Route::get('patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
        Route::put('patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
        Route::post('patients/{patient}/records', [MedicalRecordController::class, 'store'])->name('records.store');
        Route::put('records/{record}', [MedicalRecordController::class, 'update'])->name('records.update');
        Route::delete('records/{record}', [MedicalRecordController::class, 'destroy'])->name('records.destroy');

        // Prescriptions: one per visit, printable / PDF / WhatsApp
        Route::put('records/{record}/prescription', [PrescriptionController::class, 'save'])->name('prescriptions.save');
        Route::get('prescriptions/{prescription}', [PrescriptionController::class, 'show'])->name('prescriptions.show');
    });

    // Clinic manager: the clinic's doctors.
    Route::middleware('can:manage-clinic')->group(function () {
        Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
        Route::post('doctors', [DoctorController::class, 'store'])->name('doctors.store');
        Route::put('doctors/{doctor}', [DoctorController::class, 'update'])->name('doctors.update');
        Route::patch('doctors/{doctor}/toggle', [DoctorController::class, 'toggle'])->name('doctors.toggle');
    });

    // Platform admin: clinics and their subscriptions.
    Route::middleware('can:admin')->group(function () {
        Route::get('clinics', [ClinicController::class, 'index'])->name('clinics.index');
        Route::post('clinics', [ClinicController::class, 'store'])->name('clinics.store');
        Route::put('clinics/{clinic}', [ClinicController::class, 'update'])->name('clinics.update');
        Route::post('clinics/{clinic}/subscription', [ClinicController::class, 'subscription'])->name('clinics.subscription');
    });
});

require __DIR__.'/settings.php';
