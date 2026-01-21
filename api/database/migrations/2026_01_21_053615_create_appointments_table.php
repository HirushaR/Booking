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
        Schema::create('appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('staff_id')->index();
            $table->uuid('service_id')->index();
            $table->uuid('customer_id')->index();

            $table->timestamptz('start_at');
            $table->timestamptz('end_at');

            $table->string('status')->default('booked'); // booked|cancelled|completed|no_show
            $table->string('source')->default('web');    // web|admin|phone
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('staff_id')->references('id')->on('staff')->cascadeOnDelete();
            $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            // Performance indexes (availability & calendar queries)
            $table->index(['tenant_id', 'staff_id', 'start_at']);
            $table->index(['tenant_id', 'start_at']);
            $table->index(['tenant_id', 'customer_id', 'start_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
