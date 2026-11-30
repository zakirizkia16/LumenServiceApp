<?php

use Illuminate\Support\Facades\DB;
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
        // 1. Perluas enum sementara agar data 'customer' lama tidak error
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'customer', 'reader', 'editor') NOT NULL DEFAULT 'reader'");

        // 2. Konversi user lama 'customer' menjadi 'reader' sesuai modul
        DB::table('users')->where('role', 'customer')->update(['role' => 'reader']);

        // 3. Finalisasi enum sesuai kebutuhan praktikum Authorization
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('reader', 'editor', 'admin') NOT NULL DEFAULT 'reader'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'customer', 'reader', 'editor') NOT NULL DEFAULT 'customer'");
        DB::table('users')->whereIn('role', ['reader', 'editor'])->update(['role' => 'customer']);
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer'");
    }
};
