<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_trips', function (Blueprint $table) {
            $table->string('no_dn', 100)->nullable()->after('destination');
            $table->string('storage_code', 100)->nullable()->after('no_dn');
            $table->string('tarik_storage', 100)->nullable()->after('storage_code');
            $table->string('pengisian', 100)->nullable()->after('tarik_storage');

            $table->decimal('toll_amount', 15, 2)->default(0)->after('total_amount');
            $table->decimal('retribusi_amount', 15, 2)->default(0)->after('toll_amount');
            $table->decimal('cor_amount', 15, 2)->default(0)->after('retribusi_amount');
            $table->decimal('grand_total', 15, 2)->default(0)->after('cor_amount');
            $table->decimal('initial_balance', 15, 2)->default(0)->after('grand_total');
            $table->decimal('balance_difference', 15, 2)->default(0)->after('initial_balance');
        });
    }

    public function down(): void
    {
        Schema::table('driver_trips', function (Blueprint $table) {
            $table->dropColumn([
                'no_dn',
                'storage_code',
                'tarik_storage',
                'pengisian',
                'toll_amount',
                'retribusi_amount',
                'cor_amount',
                'grand_total',
                'initial_balance',
                'balance_difference',
            ]);
        });
    }
};
