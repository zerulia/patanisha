<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // False until the payment appears in a statement. An SMS alone can be faked.
        Schema::table('payments', fn (Blueprint $table) => $table->boolean('confirmed')->default(true)->index());
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['confirmed']);
            $table->dropColumn('confirmed');
        });
    }
};
