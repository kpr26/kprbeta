<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('equipments')) {
            Schema::create('equipments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

                // Klasifikasi & Identitas Utama
                $table->string('kategori', 50)->index();
                $table->string('kode_equipment', 60)->unique();
                $table->string('nama_equipment', 255);
                $table->string('sub_sistem', 120)->nullable();
                $table->unsignedInteger('jumlah_unit')->default(1);

                // Lokasi & Area Layanan
                $table->string('lokasi', 255);
                $table->string('lantai', 80)->nullable();
                $table->string('ruangan', 120)->nullable();
                $table->string('area_layanan', 255)->nullable();

                // Spesifikasi Nameplate & Kelistrikan
                $table->string('merk', 120)->nullable();
                $table->string('model_tipe', 150)->nullable();
                $table->string('nomor_seri', 150)->nullable();
                $table->string('kapasitas', 150)->nullable();
                $table->string('daya_listrik', 100)->nullable();
                $table->string('tegangan_frekuensi', 100)->nullable();
                $table->unsignedSmallInteger('tahun_pembuatan')->nullable();
                $table->date('tanggal_instalasi')->nullable();
                $table->date('masa_garansi_berakhir')->nullable();
                $table->unsignedSmallInteger('estimasi_umur_tahun')->nullable();

                // Vendor & Pemeliharaan
                $table->string('vendor_supplier', 150)->nullable();
                $table->string('kontak_vendor', 120)->nullable();
                $table->string('kondisi', 40)->default('Baik')->index();
                $table->string('status_operasional', 40)->default('Beroperasi')->index();
                $table->string('jadwal_pm', 60)->nullable();
                $table->date('tanggal_pm_terakhir')->nullable();
                $table->date('tanggal_pm_berikutnya')->nullable()->index();

                // Spesifikasi Teknis Khusus Kategori, Sparepart & Dokumentasi
                $table->json('spesifikasi_teknis')->nullable();
                $table->text('sparepart_kritis')->nullable();
                $table->text('deskripsi_fungsi')->nullable();
                $table->text('catatan_teknis')->nullable();
                $table->string('foto_unit')->nullable();
                $table->string('foto_nameplate')->nullable();

                $table->timestamps();

                $table->index(['kategori', 'kondisi']);
                $table->index(['kategori', 'status_operasional']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipments');
    }
};
