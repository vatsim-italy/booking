<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Status 3 (pending approval) no longer exists, and would fail to load.
     * Booked keeps the slot with its pilot; the cleanup would free it as a reservation.
     */
    public function up(): void
    {
        DB::table('bookings')->where('status', 3)->update(['status' => 2]);
    }
};
