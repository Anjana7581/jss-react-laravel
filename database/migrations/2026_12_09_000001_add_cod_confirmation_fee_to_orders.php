
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('cod_confirmation_fee', 10, 2)
                ->default(0)
                ->after('payment_status');

            $table->timestamp('cod_confirmation_paid_at')
                ->nullable()
                ->after('cod_confirmation_fee');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'cod_confirmation_fee',
                'cod_confirmation_paid_at',
            ]);
        });
    }
};
