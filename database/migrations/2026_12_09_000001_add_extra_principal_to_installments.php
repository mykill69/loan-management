<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Principal prepaid on top of the scheduled amortization (already included in principal_due / amount_due). */
    public function up(): void
    {
        Schema::table('installments', function (Blueprint $table) {
            $table->decimal('extra_principal', 15, 2)->default(0)->after('principal_due');
        });
    }

    public function down(): void
    {
        Schema::table('installments', function (Blueprint $table) {
            $table->dropColumn('extra_principal');
        });
    }
};
