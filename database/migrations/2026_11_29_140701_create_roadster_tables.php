<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id(); $table->decimal('usd_to_ugx',12,2)->default(3700); $table->unsignedInteger('hold_hours')->default(48);
            $table->string('company_name')->default('RoadSter Logistics'); $table->string('company_address')->nullable(); $table->string('company_phone')->nullable(); $table->string('company_email')->nullable(); $table->string('whatsapp')->nullable();
            $table->text('bank_details')->nullable(); $table->timestamps();
        });
        Schema::create('destination_countries', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->char('code',2)->unique(); $table->text('import_notes')->nullable();
            $table->unsignedInteger('max_vehicle_age_years')->nullable(); $table->boolean('requires_preexport_inspection')->default(true); $table->timestamps();
        });
        Schema::create('destination_ports', function (Blueprint $table) {
            $table->id(); $table->foreignId('country_id')->constrained('destination_countries')->cascadeOnDelete(); $table->string('name'); $table->timestamps();
        });
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id(); $table->string('stock_code')->unique(); $table->string('chassis_number')->unique(); $table->string('make'); $table->string('model'); $table->unsignedInteger('year');
            $table->decimal('price_usd',12,2); $table->unsignedInteger('mileage_km')->default(0); $table->string('transmission'); $table->string('fuel_type'); $table->enum('drive_type',['2WD','4WD']);
            $table->string('body_style'); $table->unsignedInteger('engine_cc')->nullable(); $table->string('color')->nullable(); $table->string('grade')->nullable(); $table->text('auction_notes')->nullable();
            $table->string('inspection_sheet_path')->nullable(); $table->string('port_of_origin'); $table->enum('status',['available','reserved','sold','shipping','delivered'])->default('available'); $table->boolean('is_featured')->default(false);
            $table->timestamps(); $table->softDeletes();
        });
        Schema::create('vehicle_images', function (Blueprint $table) {
            $table->id(); $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete(); $table->string('path'); $table->unsignedInteger('sort_order')->default(0); $table->boolean('is_primary')->default(false); $table->timestamps();
        });
        Schema::create('freight_rates', function (Blueprint $table) {
            $table->id(); $table->string('origin_port'); $table->foreignId('destination_port_id')->constrained('destination_ports')->cascadeOnDelete(); $table->enum('shipping_method',['roro','container']);
            $table->decimal('freight_usd',12,2); $table->decimal('insurance_percent',5,2)->default(3); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('watchlists', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete(); $table->decimal('last_known_price',12,2)->nullable(); $table->timestamps(); $table->unique(['user_id','vehicle_id']);
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id(); $table->string('order_number')->unique(); $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete(); $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('destination_port_id')->constrained()->restrictOnDelete(); $table->enum('shipping_method',['roro','container']); $table->decimal('vehicle_price_usd',12,2); $table->decimal('freight_usd',12,2);
            $table->decimal('insurance_usd',12,2)->default(0); $table->decimal('total_usd',12,2); $table->enum('incoterm',['FOB','CIF']); $table->enum('order_status',['reserved','pending_payment','paid','shipping','delivered','cancelled'])->default('reserved');
            $table->timestamp('hold_expires_at')->nullable(); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('invoices', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete(); $table->string('invoice_number')->unique(); $table->enum('type',['proforma','commercial']); $table->timestamp('issued_at'); $table->json('items'); $table->decimal('total_usd',12,2); $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete(); $table->decimal('amount_usd',12,2); $table->enum('method',['bank_transfer','card','mobile_money']);
            $table->string('reference'); $table->string('proof_path')->nullable(); $table->enum('status',['pending','verified','rejected'])->default('pending'); $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable(); $table->text('rejection_reason')->nullable(); $table->timestamps();
        });
        Schema::create('shipments', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete(); $table->string('vessel_name')->nullable(); $table->string('voyage_or_container_no')->nullable(); $table->date('etd')->nullable(); $table->date('eta')->nullable();
            $table->date('actual_arrival')->nullable(); $table->string('status')->default('Payment Verified'); $table->string('courier_name')->nullable(); $table->string('courier_tracking_no')->nullable(); $table->timestamps();
        });
        Schema::create('shipment_events', function (Blueprint $table) {
            $table->id(); $table->foreignId('shipment_id')->constrained()->cascadeOnDelete(); $table->string('milestone'); $table->text('note')->nullable(); $table->timestamp('occurred_at');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete(); $table->timestamps();
        });
        Schema::create('order_documents', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete(); $table->string('type'); $table->string('file_path'); $table->date('issue_date')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete(); $table->boolean('visible_to_buyer')->default(true); $table->timestamps();
        });
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete(); $table->string('name'); $table->string('email'); $table->string('phone')->nullable(); $table->text('message');
            $table->enum('status',['open','in_progress','closed'])->default('open'); $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('inquiry_messages', function (Blueprint $table) {
            $table->id(); $table->foreignId('inquiry_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->text('body'); $table->timestamps();
        });
        Schema::create('notifications_log', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('channel')->default('log'); $table->string('subject'); $table->text('body');
            $table->string('related_type')->nullable(); $table->unsignedBigInteger('related_id')->nullable(); $table->timestamp('sent_at'); $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('action'); $table->string('subject_type')->nullable(); $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('old_values')->nullable(); $table->json('new_values')->nullable(); $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['audit_logs','notifications_log','inquiry_messages','inquiries','order_documents','shipment_events','shipments','payments','invoices','orders','watchlists','freight_rates','vehicle_images','vehicles','destination_ports','destination_countries','settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
