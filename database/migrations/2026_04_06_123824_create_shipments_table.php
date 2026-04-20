<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sender_address_id')->constrained('addresses');
            $table->foreignId('receiver_address_id')->constrained('addresses');
            $table->string('sender_name');
            $table->string('sender_phone');
            $table->string('sender_email')->nullable();
            $table->string('receiver_name');
            $table->string('receiver_phone');
            $table->string('receiver_email')->nullable();
            $table->enum('shipment_type', ['parcel', 'document', 'fragile', 'heavy'])->default('parcel');
            $table->decimal('weight', 8, 2);
            $table->integer('unit_count')->default(1);
            $table->enum('scope', ['local', 'international'])->default('local');
            $table->enum('status', ['pending', 'in_transit', 'delivered', 'cancelled'])->default('pending');
            $table->decimal('cost', 10, 2)->default(0);
            $table->enum('payment_method', ['cod', 'card', 'bank_transfer'])->default('cod');
            $table->text('notes')->nullable();
            $table->timestamp('estimated_delivery')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
