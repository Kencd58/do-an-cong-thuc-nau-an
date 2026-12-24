<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            // SQLite cannot add a CHECK constraint to an existing column.
            if (DB::table('users')->whereNotIn('isAdmin', [0, 1])->exists()) {
                throw new RuntimeException('Invalid users.isAdmin value. Expected 0 or 1.');
            }

            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement("
                    CREATE TRIGGER chk_users_isAdmin_{$event}
                    BEFORE {$event} ON users
                    WHEN NEW.isAdmin NOT IN (0, 1)
                    BEGIN
                        SELECT RAISE(ABORT, 'users.isAdmin must be 0 or 1');
                    END
                ");
            }

            return;
        }

        DB::statement('ALTER TABLE users ADD CONSTRAINT chk_users_isAdmin CHECK (isAdmin IN (0, 1))');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS chk_users_isAdmin_INSERT');
            DB::statement('DROP TRIGGER IF EXISTS chk_users_isAdmin_UPDATE');

            return;
        }

        DB::statement('ALTER TABLE users DROP CONSTRAINT chk_users_isAdmin');
    }
};
