<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kl_customer_groups')) {
            Schema::create('kl_customer_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->timestamps();
                $table->boolean('is_demo')->default(false);
            });
        }

        if (!Schema::hasTable('kl_customers')) {
            Schema::create('kl_customers', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('company_name')->nullable();
                $table->string('contact_person')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->string('gstin')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('group_id')->nullable()->index();
                $table->timestamps();
                $table->boolean('is_demo')->default(false);
            });
        }

        if (!Schema::hasTable('kl_enquiries')) {
            Schema::create('kl_enquiries', function (Blueprint $table) {
                $table->id();
                $table->string('type')->default('enquiry');
                $table->string('name', 120);
                $table->string('phone', 30);
                $table->string('email')->nullable();
                $table->string('sample_type', 60)->nullable();
                $table->text('message')->nullable();
                $table->timestamps();
                $table->index('created_at');
            });
        }

        if (!Schema::hasTable('kl_report_types')) {
            Schema::create('kl_report_types', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('title');
                $table->string('quantity_label', 50)->default('Quantity');
                $table->string('default_nature_of_sample')->nullable();
                $table->text('default_remarks')->nullable();
                $table->text('default_notes')->nullable();
                $table->longText('visible_fields')->nullable();
                $table->boolean('active')->default(true);
                $table->boolean('show_specification')->default(true);
                $table->longText('custom_columns')->nullable();
                $table->longText('table_columns')->nullable();
                $table->timestamps();
                $table->boolean('is_demo')->default(false);
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('kl_parameters')) {
            Schema::create('kl_parameters', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('report_type_id');
                $table->string('name');
                $table->string('short_code', 50)->nullable();
                $table->string('unit')->nullable();
                $table->string('specification')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->string('hsn_code')->nullable();
                $table->integer('display_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->boolean('is_demo')->default(false);
                $table->softDeletes();
                $table->index(['report_type_id', 'active']);
            });
        }

        if (!Schema::hasTable('kl_reports')) {
            Schema::create('kl_reports', function (Blueprint $table) {
                $table->id();
                $table->string('report_no')->unique();
                $table->unsignedBigInteger('report_type_id');
                $table->date('sample_date')->nullable();
                $table->date('coa_date')->nullable();
                $table->string('party_name')->nullable();
                $table->string('customer_name')->nullable();
                $table->text('address')->nullable();
                $table->string('sample_name')->nullable();
                $table->string('nature_of_sample')->nullable();
                $table->string('vehicle_no')->nullable();
                $table->string('bill_no')->nullable();
                $table->string('bags_tons')->nullable();
                $table->string('buyer')->nullable();
                $table->string('seller')->nullable();
                $table->string('depositor_name')->nullable();
                $table->string('cid_no')->nullable();
                $table->string('si_no')->nullable();
                $table->string('lot_no')->nullable();
                $table->text('remarks')->nullable();
                $table->text('notes')->nullable();
                $table->string('status')->default('draft');
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->softDeletes();
                $table->timestamps();
                $table->boolean('is_demo')->default(false);
                $table->index(['report_type_id', 'status']);
            });
        }

        if (!Schema::hasTable('kl_report_results')) {
            Schema::create('kl_report_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('report_id');
                $table->unsignedBigInteger('parameter_id')->index();
                $table->string('result')->nullable();
                $table->string('specification')->nullable();
                $table->longText('custom_values')->nullable();
                $table->boolean('enabled')->default(true);
                $table->integer('display_order')->default(0);
                $table->timestamps();
                $table->index(['report_id', 'parameter_id']);
            });
        }

        if (!Schema::hasTable('kl_invoices')) {
            Schema::create('kl_invoices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('report_id')->nullable()->unique();
                $table->string('invoice_no')->unique();
                $table->string('party_name')->nullable();
                $table->string('customer_name')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->text('customer_address')->nullable();
                $table->string('customer_phone')->nullable();
                $table->string('customer_email')->nullable();
                $table->string('customer_gstin')->nullable();
                $table->decimal('subtotal', 10, 2)->default(0);
                $table->decimal('gst_percent', 5, 2)->default(0);
                $table->decimal('gst_amount', 10, 2)->default(0);
                $table->decimal('total_amount', 10, 2)->default(0);
                $table->boolean('gst_enabled')->default(true);
                $table->string('status')->default('unpaid');
                $table->boolean('is_custom')->default(false);
                $table->timestamps();
                $table->boolean('is_demo')->default(false);
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('kl_invoice_items')) {
            Schema::create('kl_invoice_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_id')->index();
                $table->unsignedBigInteger('parameter_id')->nullable()->index();
                $table->string('name');
                $table->string('unit')->nullable();
                $table->string('hsn_code')->nullable();
                $table->decimal('rate', 10, 2)->default(0);
                $table->integer('qty')->default(1);
                $table->decimal('amount', 10, 2)->default(0);
                $table->integer('display_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('kl_lab_settings')) {
            Schema::create('kl_lab_settings', function (Blueprint $table) {
                $table->id();
                $table->string('lab_name')->default('KRISHI ANALYTICAL LAB');
                $table->string('tagline')->default('Discovering Solutions, One Test at a Time');
                $table->text('address')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('website')->default('https://krishianalyticallab.com');
                $table->string('logo_path')->nullable();
                $table->string('seal_path')->nullable();
                $table->string('signature_path')->nullable();
                $table->decimal('default_gst_percent', 5, 2)->default(18);
                $table->boolean('gst_enabled')->default(true);
                $table->string('gstin')->nullable();
                $table->string('invoice_prefix')->default('KAL-INV-');
                $table->timestamps();
                $table->string('smtp_host')->nullable();
                $table->unsignedSmallInteger('smtp_port')->nullable()->default(587);
                $table->string('smtp_username')->nullable();
                $table->string('smtp_password')->nullable();
                $table->string('smtp_encryption')->nullable();
                $table->string('mail_from_address')->nullable();
                $table->string('mail_from_name')->nullable();
            });
        }

        if (!Schema::hasTable('kl_landing_contents')) {
            Schema::create('kl_landing_contents', function (Blueprint $table) {
                $table->id();
                $table->string('hero_badge')->default('NABL-Standard Laboratory • Kangeyam');
                $table->string('hero_title')->default('Accurate Lab Reports. Delivered Fast.');
                $table->string('hero_highlight')->default('Reports.');
                $table->text('hero_desc')->nullable();
                $table->string('hero_image')->nullable();
                $table->string('about_title')->default('About Krishi Analytical Lab');
                $table->text('about_desc')->nullable();
                $table->string('about_image')->nullable();
                $table->string('contact_phone')->default('+91 63793 12357');
                $table->string('contact_email')->default('krishianalyticallab@gmail.com');
                $table->text('contact_address')->nullable();
                $table->string('contact_hours')->default('Mon - Sat: 9am - 6pm');
                $table->text('map_embed_url')->nullable();
                $table->timestamps();
                $table->string('stat1_value', 50)->default('5');
                $table->string('stat1_label', 100)->default('Report Types');
                $table->string('stat2_value', 50)->default('38+');
                $table->string('stat2_label', 100)->default('Test Parameters');
                $table->string('stat3_value', 50)->default('1000+');
                $table->string('stat3_label', 100)->default('Reports Generated');
                $table->string('stat4_value', 50)->default('24/7');
                $table->string('stat4_label', 100)->default('Support');
            });
        }

        if (!Schema::hasTable('kl_testimonials')) {
            Schema::create('kl_testimonials', function (Blueprint $table) {
                $table->id();
                $table->string('company');
                $table->string('type')->nullable();
                $table->string('loc')->nullable();
                $table->text('text');
                $table->unsignedTinyInteger('rating')->default(5);
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('kl_visits')) {
            Schema::create('kl_visits', function (Blueprint $table) {
                $table->id();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent')->nullable();
                $table->string('page_url')->default('/');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kl_visits');
        Schema::dropIfExists('kl_testimonials');
        Schema::dropIfExists('kl_landing_contents');
        Schema::dropIfExists('kl_lab_settings');
        Schema::dropIfExists('kl_invoice_items');
        Schema::dropIfExists('kl_invoices');
        Schema::dropIfExists('kl_report_results');
        Schema::dropIfExists('kl_reports');
        Schema::dropIfExists('kl_parameters');
        Schema::dropIfExists('kl_report_types');
        Schema::dropIfExists('kl_enquiries');
        Schema::dropIfExists('kl_customers');
        Schema::dropIfExists('kl_customer_groups');
    }
};
