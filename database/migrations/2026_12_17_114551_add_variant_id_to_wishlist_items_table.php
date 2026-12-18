
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Step 1: Add a separate index for user_id.
        // This allows MySQL to retain the user foreign key
        // after dropping the old composite unique index.
        Schema::table('wishlist_items', function (Blueprint $table) {
            $table->index('user_id', 'wishlist_items_user_id_index');
        });

        // Step 2: Remove the old unique constraint.
        Schema::table('wishlist_items', function (Blueprint $table) {
            $table->dropUnique(
                'wishlist_items_user_id_product_id_unique'
            );
        });

        // Step 3: Add variant_id if it does not already exist.
        if (!Schema::hasColumn('wishlist_items', 'variant_id')) {
            Schema::table('wishlist_items', function (Blueprint $table) {
                $table->foreignId('variant_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('product_variants')
                    ->cascadeOnDelete();
            });
        }

        // Step 4: Add the new composite unique constraint.
        Schema::table('wishlist_items', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'product_id', 'variant_id'],
                'wishlist_user_product_variant_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('wishlist_items', function (Blueprint $table) {
            $table->dropUnique(
                'wishlist_user_product_variant_unique'
            );
        });

        if (Schema::hasColumn('wishlist_items', 'variant_id')) {
            Schema::table('wishlist_items', function (Blueprint $table) {
                $table->dropForeign(['variant_id']);
                $table->dropColumn('variant_id');
            });
        }

        Schema::table('wishlist_items', function (Blueprint $table) {
            $table->dropIndex('wishlist_items_user_id_index');

            $table->unique(
                ['user_id', 'product_id'],
                'wishlist_items_user_id_product_id_unique'
            );
        });
    }
};
