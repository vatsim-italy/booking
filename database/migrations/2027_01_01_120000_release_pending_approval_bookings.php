<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Status 3 (pending approval) no longer exists, and would fail to load.
     * Reserved keeps the pilot on the booking.
     */
    public function up(): void
    {
        DB::table('bookings')->where('status', 3)->update(['status' => 1]);
    }
};
