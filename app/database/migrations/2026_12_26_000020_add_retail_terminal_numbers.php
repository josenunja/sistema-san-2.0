<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE cash_sessions ADD COLUMN terminal_number smallint CHECK(terminal_number BETWEEN 1 AND 3);
CREATE UNIQUE INDEX cash_sessions_one_open_terminal ON cash_sessions(tenant_id,warehouse_id,terminal_number)
WHERE closed_at IS NULL AND terminal_number IS NOT NULL;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP INDEX cash_sessions_one_open_terminal; ALTER TABLE cash_sessions DROP COLUMN terminal_number;');
    }
};
