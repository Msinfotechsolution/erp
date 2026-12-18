<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['lab_reports', 'lab_report_types', 'lab_parameters'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        if (! Schema::hasTable('lab_customers')) {
            Schema::create('lab_customers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('name');
                $table->string('phone', 30)->nullable();
                $table->string('email')->nullable();
                $table->string('gender', 20)->nullable();
                $table->string('age', 20)->nullable();
                $table->string('address')->nullable();
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lab_enquiries')) {
            Schema::create('lab_enquiries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('name');
                $table->string('phone', 30)->nullable();
                $table->string('email')->nullable();
                $table->string('subject')->nullable();
                $table->text('message')->nullable();
                $table->string('source', 40)->default('website');
                $table->string('status', 30)->default('new');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lab_invoices')) {
            Schema::create('lab_invoices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('invoice_no', 40)->index();
                $table->unsignedBigInteger('lab_report_id')->nullable()->index();
                $table->string('customer_name');
                $table->string('customer_phone', 30)->nullable();
                $table->date('invoice_date');
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('gst_rate', 5, 2)->default(0);
                $table->decimal('gst_amount', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->string('payment_status', 20)->default('unpaid');
                $table->boolean('is_custom')->default(false);
                $table->text('items')->nullable();
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lab_staff')) {
            Schema::create('lab_staff', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('role', 40)->default('Technician');
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lab_settings')) {
            Schema::create('lab_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable()->unique();
                $table->string('lab_name')->nullable();
                $table->string('tagline')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email')->nullable();
                $table->string('address')->nullable();
                $table->string('gstin', 40)->nullable();
                $table->string('report_prefix', 20)->nullable();
                $table->string('report_footer')->nullable();
                $table->string('hero_title')->nullable();
                $table->string('hero_subtitle')->nullable();
                $table->text('about_text')->nullable();
                $table->string('cms_phone', 40)->nullable();
                $table->string('cms_email')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_settings');
        Schema::dropIfExists('lab_staff');
        Schema::dropIfExists('lab_invoices');
        Schema::dropIfExists('lab_enquiries');
        Schema::dropIfExists('lab_customers');
    }
};
