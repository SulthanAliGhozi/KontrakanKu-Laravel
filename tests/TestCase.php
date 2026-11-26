<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'pgsql') {
            try {
                DB::statement("UPDATE pg_cast SET castcontext = 'a' WHERE (castsource = 'integer'::regtype AND casttarget = 'boolean'::regtype) OR (castsource = 'boolean'::regtype AND casttarget = 'integer'::regtype)");
            } catch (\Throwable $e) {}

            $tables = ['users', 'house_members', 'duty_logs', 'wallet_transactions', 'poll_votes', 'personal_transactions', 'realtime_events', 'chore_logs'];
            foreach ($tables as $t) {
                try {
                    DB::statement("SELECT setval(pg_get_serial_sequence('{$t}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$t}\"), 1))");
                } catch (\Throwable $e) {}
            }
        }
    }
}
