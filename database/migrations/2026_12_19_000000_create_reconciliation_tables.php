<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 50)->unique();
            $table->string('customer');
            $table->json('phones');
            $table->unsignedBigInteger('amount');
            $table->date('issued_on');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt', 50)->unique();
            $table->dateTime('paid_at')->index();
            $table->unsignedBigInteger('amount');
            $table->string('phone', 20)->nullable();
            $table->string('payer');
            $table->string('reference');
            $table->string('status', 20)->default('unmatched')->index();
            $table->string('rule', 50)->nullable();
            $table->text('reason')->nullable();
            $table->json('candidates')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};
