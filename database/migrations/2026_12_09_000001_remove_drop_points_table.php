<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('pengiriman_trackings') && Schema::hasColumn('pengiriman_trackings', 'drop_point_id')) {
            Schema::table('pengiriman_trackings', function (Blueprint $table) {
                $table->dropForeign(['drop_point_id']);
                $table->dropColumn('drop_point_id');
            });
        }

        Schema::dropIfExists('drop_points');
    }

    public function down(): void
    {
        // Sengaja dikosongkan karena fitur drop point telah dihapus dari sistem.
    }
};
