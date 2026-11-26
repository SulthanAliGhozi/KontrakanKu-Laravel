<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            // 1. MySQL FIELD() compatibility function
            DB::statement("
                CREATE OR REPLACE FUNCTION field(text, variadic text[]) RETURNS integer AS \$\$
                  SELECT coalesce(
                    (SELECT i FROM generate_subscripts(\$2, 1) i WHERE \$2[i] = \$1 LIMIT 1),
                    0
                  );
                \$\$ LANGUAGE sql IMMUTABLE;
            ");

            // 2. MySQL DATE_FORMAT() and CURDATE() compatibility functions
            DB::statement("
                CREATE OR REPLACE FUNCTION date_format(timestamp, text) RETURNS text AS \$\$
                  SELECT to_char(\$1, replace(replace(\$2, '%Y', 'YYYY'), '%m', 'MM'));
                \$\$ LANGUAGE sql IMMUTABLE;
            ");

            DB::statement("
                CREATE OR REPLACE FUNCTION date_format(date, text) RETURNS text AS \$\$
                  SELECT to_char(\$1, replace(replace(\$2, '%Y', 'YYYY'), '%m', 'MM'));
                \$\$ LANGUAGE sql IMMUTABLE;
            ");

            DB::statement("
                CREATE OR REPLACE FUNCTION curdate() RETURNS date AS \$\$
                  SELECT CURRENT_DATE;
                \$\$ LANGUAGE sql STABLE;
            ");

            // MySQL FORMAT(number, decimals) compatibility functions
            DB::unprepared("
                CREATE OR REPLACE FUNCTION format(numeric, integer) RETURNS text AS \$\$
                  SELECT to_char(\$1, 'FM999,999,999,999');
                \$\$ LANGUAGE sql IMMUTABLE;

                CREATE OR REPLACE FUNCTION format(bigint, integer) RETURNS text AS \$\$
                  SELECT to_char(\$1, 'FM999,999,999,999');
                \$\$ LANGUAGE sql IMMUTABLE;

                CREATE OR REPLACE FUNCTION format(integer, integer) RETURNS text AS \$\$
                  SELECT to_char(\$1, 'FM999,999,999,999');
                \$\$ LANGUAGE sql IMMUTABLE;
            ");

            // 3. MySQL / SQLite Boolean = Integer operator compatibility
            DB::unprepared("
                CREATE OR REPLACE FUNCTION boolean_eq_int(boolean, integer) RETURNS boolean AS \$\$
                  SELECT \$1 = (\$2 <> 0);
                \$\$ LANGUAGE sql IMMUTABLE;

                CREATE OR REPLACE FUNCTION int_eq_boolean(integer, boolean) RETURNS boolean AS \$\$
                  SELECT (\$1 <> 0) = \$2;
                \$\$ LANGUAGE sql IMMUTABLE;

                DROP OPERATOR IF EXISTS = (boolean, integer);
                CREATE OPERATOR = (
                  LEFTARG = boolean,
                  RIGHTARG = integer,
                  PROCEDURE = boolean_eq_int,
                  COMMUTATOR = =
                );

                DROP OPERATOR IF EXISTS = (integer, boolean);
                CREATE OPERATOR = (
                  LEFTARG = integer,
                  RIGHTARG = boolean,
                  PROCEDURE = int_eq_boolean,
                  COMMUTATOR = =
                );

                CREATE OR REPLACE FUNCTION boolean_neq_int(boolean, integer) RETURNS boolean AS \$\$
                  SELECT \$1 <> (\$2 <> 0);
                \$\$ LANGUAGE sql IMMUTABLE;

                CREATE OR REPLACE FUNCTION int_neq_boolean(integer, boolean) RETURNS boolean AS \$\$
                  SELECT (\$1 <> 0) <> \$2;
                \$\$ LANGUAGE sql IMMUTABLE;

                DROP OPERATOR IF EXISTS <> (boolean, integer);
                CREATE OPERATOR <> (
                  LEFTARG = boolean,
                  RIGHTARG = integer,
                  PROCEDURE = boolean_neq_int,
                  COMMUTATOR = <>
                );

                DROP OPERATOR IF EXISTS <> (integer, boolean);
                CREATE OPERATOR <> (
                  LEFTARG = integer,
                  RIGHTARG = boolean,
                  PROCEDURE = int_neq_boolean,
                  COMMUTATOR = <>
                );

                -- Enable implicit/assignment cast between integer and boolean
                UPDATE pg_cast SET castcontext = 'a' WHERE (castsource = 'integer'::regtype AND casttarget = 'boolean'::regtype) OR (castsource = 'boolean'::regtype AND casttarget = 'integer'::regtype);
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("DROP OPERATOR IF EXISTS = (boolean, integer)");
            DB::statement("DROP OPERATOR IF EXISTS = (integer, boolean)");
            DB::statement("DROP OPERATOR IF EXISTS <> (boolean, integer)");
            DB::statement("DROP OPERATOR IF EXISTS <> (integer, boolean)");
            DB::statement("DROP FUNCTION IF EXISTS field(text, variadic text[])");
            DB::statement("DROP FUNCTION IF EXISTS date_format(timestamp, text)");
            DB::statement("DROP FUNCTION IF EXISTS date_format(date, text)");
            DB::statement("DROP FUNCTION IF EXISTS boolean_eq_int(boolean, integer)");
            DB::statement("DROP FUNCTION IF EXISTS int_eq_boolean(integer, boolean)");
            DB::statement("DROP FUNCTION IF EXISTS boolean_neq_int(boolean, integer)");
            DB::statement("DROP FUNCTION IF EXISTS int_neq_boolean(integer, boolean)");
        }
    }
};
