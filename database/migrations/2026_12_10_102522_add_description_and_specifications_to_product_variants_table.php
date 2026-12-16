
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (!Schema::hasColumn('product_variants', 'description')) {
                $table->longText('description')->nullable();
            }

            if (!Schema::hasColumn('product_variants', 'specifications')) {
                $table->json('specifications')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'description')) {
                $table->dropColumn('description');
            }

            if (Schema::hasColumn('product_variants', 'specifications')) {
                $table->dropColumn('specifications');
            }
        });
    }
};
