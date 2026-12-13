<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_ticket_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('quantity')->nullable();
            // null = anyone who may attend the event; members = signed-in member businesses only;
            // selected = only those passing the event's tier / standing rules.
            $table->string('audience_restriction')->nullable();
            $table->dateTime('sales_start_at')->nullable();
            $table->dateTime('sales_end_at')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('event_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_event_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('title');
            $table->string('speaker')->nullable();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('event_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role'); // manager | front_desk | check_in
            $table->timestamps();
            $table->unique(['chamber_event_id', 'user_id']);
        });

        Schema::create('event_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('chamber_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('business_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('buyer_name');
            $table->string('buyer_email');
            $table->string('buyer_phone')->nullable();
            $table->decimal('total', 10, 2)->default(0);
            $table->string('status')->default('pending')->index(); // pending | paid | free | cancelled | refunded
            $table->string('payment_method')->nullable(); // lenco | cash | bank_deposit | free | office (chosen, not yet paid)
            $table->string('gateway_reference')->nullable()->index();
            $table->json('gateway_payload')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('proof_of_payment_path')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->string('receipt_number')->nullable()->unique();
            $table->string('receipt_path')->nullable();
            $table->string('refund_method')->nullable();
            $table->text('refund_note')->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('refunded_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('event_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chamber_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_ticket_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('attendee_name');
            $table->string('attendee_email')->nullable();
            $table->string('attendee_phone')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('code')->unique();
            $table->string('qr_token', 64)->unique();
            $table->string('status')->default('reserved')->index(); // reserved | valid | waitlisted | cancelled
            $table->dateTime('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('transferred_from')->nullable();
            $table->timestamps();
        });

        Schema::create('event_print_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_ticket_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('method'); // cash | bank_deposit | waived
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Partner events: people who said they're interested (the chamber's mobilisation list).
        Schema::create('event_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamber_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('organisation')->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['chamber_event_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_interests');
        Schema::dropIfExists('event_print_charges');
        Schema::dropIfExists('event_tickets');
        Schema::dropIfExists('event_orders');
        Schema::dropIfExists('event_staff');
        Schema::dropIfExists('event_sessions');
        Schema::dropIfExists('event_ticket_types');
    }
};
