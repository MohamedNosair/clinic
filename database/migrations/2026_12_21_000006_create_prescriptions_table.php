<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medical_record_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            // [{name, dose, frequency, duration}]
            $table->json('items');
            $table->text('instructions')->nullable();
            $table->timestamps();

            // Prescription numbers run per clinic.
            $table->unique(['clinic_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
