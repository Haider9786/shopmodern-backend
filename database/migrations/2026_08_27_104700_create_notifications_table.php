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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('customer_email')->nullable();
            $table->string('title');
            $table->text('message');
            $table->enum('category', ['account', 'order', 'payment', 'returns', 'wishlist', 'promotions', 'reviews', 'admin']);
            $table->enum('type', ['info', 'success', 'warning', 'error'])->default('info');
            $table->enum('audience', ['customer', 'admin', 'all'])->default('customer');
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('related_type')->nullable();
            $table->boolean('read')->default(false);
            $table->string('action_url')->nullable();
            $table->timestamps();

            $table->index(['customer_email', 'created_at']);
            $table->index(['customer_email', 'read']);
            $table->index(['audience', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
