<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM('paid', 'pending', 'overdue', 'cancelled') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        // Move any cancelled invoices back to pending before reverting
        DB::statement("UPDATE invoices SET status = 'pending' WHERE status = 'cancelled'");
        DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM('paid', 'pending', 'overdue') NOT NULL DEFAULT 'pending'");
    }
};
