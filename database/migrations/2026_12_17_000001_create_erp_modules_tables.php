<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Accounts ----------
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('code', 40)->nullable();
            $table->string('name');
            $table->string('type', 20)->default('cash'); // cash | bank | income | expense | party
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('account_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('account_id')->index();
            $table->date('txn_date');
            $table->string('txn_type', 20)->default('credit'); // credit = money in, debit = money out
            $table->string('category', 80)->nullable();
            $table->string('reference_no', 80)->nullable();
            $table->string('payment_mode', 20)->default('cash'); // cash | bank | upi | cheque
            $table->string('description')->nullable();
            $table->decimal('amount', 14, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        // ---------- Attendance ----------
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('employee_code', 40)->nullable();
            $table->string('name');
            $table->string('designation')->nullable();
            $table->string('department')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->date('join_date')->nullable();
            $table->decimal('salary', 12, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->date('attendance_date');
            $table->string('status', 20)->default('present'); // present | absent | half_day | leave
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'attendance_date']);
        });

        // ---------- Krish Lab Reports ----------
        Schema::create('lab_report_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('code', 40)->nullable();
            $table->string('name');
            $table->string('sample_type')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('description')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('lab_parameters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('report_type_id')->index();
            $table->string('name');
            $table->string('unit', 40)->nullable();
            $table->string('normal_range', 80)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lab_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('report_no', 40)->nullable()->index();
            $table->string('patient_name');
            $table->string('patient_phone', 30)->nullable();
            $table->string('patient_age', 20)->nullable();
            $table->string('patient_gender', 20)->nullable();
            $table->string('doctor_name')->nullable();
            $table->unsignedBigInteger('report_type_id')->nullable()->index();
            $table->string('sample_type')->nullable();
            $table->date('collected_at')->nullable();
            $table->date('reported_at')->nullable();
            $table->string('status', 20)->default('pending'); // pending | completed | delivered
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('lab_report_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lab_report_id')->index();
            $table->string('parameter_name');
            $table->string('value')->nullable();
            $table->string('unit', 40)->nullable();
            $table->string('normal_range', 80)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_report_results');
        Schema::dropIfExists('lab_reports');
        Schema::dropIfExists('lab_parameters');
        Schema::dropIfExists('lab_report_types');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('account_transactions');
        Schema::dropIfExists('accounts');
    }
};
