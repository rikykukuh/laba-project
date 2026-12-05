<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('temp_adjustment', 15, 0)->default(0)->after('discount');
            $table->text('remarks_adjustment')->nullable()->after('temp_adjustment');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['temp_adjustment', 'remarks_adjustment']);
        });
    }
};
