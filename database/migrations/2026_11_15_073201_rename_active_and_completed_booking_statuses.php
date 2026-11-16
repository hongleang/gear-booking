<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rename the "active" and "completed" booking statuses to "checked_out" and "returned".
     */
    public function up(): void
    {
        DB::table('bookings')->where('status', 'active')->update(['status' => 'checked_out']);
        DB::table('bookings')->where('status', 'completed')->update(['status' => 'returned']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('bookings')->where('status', 'checked_out')->update(['status' => 'active']);
        DB::table('bookings')->where('status', 'returned')->update(['status' => 'completed']);
    }
};
