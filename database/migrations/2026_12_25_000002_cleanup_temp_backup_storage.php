<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    /**
     * Hapus sisa arsip sementara (gdrive_kpr_backup_*.zip, batch_pdf_*, pdf_thumbs, signatures)
     * di storage/app/temp yang sebelumnya menumpuk hingga bergiga-giga byte di Hostinger.
     */
    public function up(): void
    {
        $tempDir = storage_path('app/temp');
        if (is_dir($tempDir)) {
            File::cleanDirectory($tempDir);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // File temporary tidak perlu dikembalikan
    }
};
