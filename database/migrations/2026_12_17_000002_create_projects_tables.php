<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('allocated_hours', 8, 2)->default(0);
            $table->string('status')->default('active'); // active, on_hold, completed
            $table->string('priority')->default('medium'); // low, medium, high
            $table->string('manager_name')->nullable();
            $table->timestamps();
        });

        Schema::create('erp_project_tasks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('project_id')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('assigned_to')->nullable();
            $table->string('priority')->default('medium');
            $table->string('status')->default('todo'); // todo, in_progress, review, done
            $table->date('deadline')->nullable();
            $table->decimal('allocated_hours', 8, 2)->default(0);
            $table->decimal('spent_hours', 8, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('erp_timesheets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('project_id')->index();
            $table->unsignedBigInteger('task_id')->nullable()->index();
            $table->unsignedBigInteger('employee_id')->nullable()->index();
            $table->date('work_date');
            $table->decimal('hours', 6, 2)->default(0);
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_timesheets');
        Schema::dropIfExists('erp_project_tasks');
        Schema::dropIfExists('erp_projects');
    }
};
