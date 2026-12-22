<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            // Path relatif pada disk "public", mis. posters/abc123.jpg
            $table->string('poster_path')->nullable();

            // Pemilik konten di Creator Studio. Null bila akun creator-nya dihapus.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn('poster_path');
        });
    }
};
