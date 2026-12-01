<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->where('company_phone', '+256 700 000 000')
            ->update(['company_phone' => '+256776256104']);

        DB::table('settings')
            ->where('whatsapp', '+256700000000')
            ->update(['whatsapp' => '+256776256104']);
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('company_phone', '+256776256104')
            ->update(['company_phone' => '+256 700 000 000']);

        DB::table('settings')
            ->where('whatsapp', '+256776256104')
            ->update(['whatsapp' => '+256700000000']);
    }
};
