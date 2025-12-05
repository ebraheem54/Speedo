<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Foreign key for location
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();

            // Foreign key for user
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Foreign key for driver (nullable)
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();

            // Other columns
            $table->enum('status', ['pending', 'assigned_a_driver', 'picked_up', 'delivered', 'cancelled'])->default('pending');
            $table->double('total_price');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('Orders');
    }
};
