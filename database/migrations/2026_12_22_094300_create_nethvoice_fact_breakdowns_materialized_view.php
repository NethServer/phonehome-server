<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * One row per key of every NethVoice object fact (last 7 days). Nested objects fill subitem, booleans are 1 or 0.
     */
    public function up(): void
    {
        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_fact_breakdowns AS
            SELECT
                i.id AS installation_id,
                m ->> 'id' AS module_id,
                substr(fact.key, length('nethvoice_') + 1) AS fact,
                item.key AS item,
                subitem.key AS subitem,
                CASE jsonb_typeof(COALESCE(subitem.value, item.value))
                    WHEN 'number' THEN COALESCE(subitem.value, item.value)::numeric
                    WHEN 'boolean' THEN COALESCE(subitem.value, item.value)::boolean::int
                END AS value
            FROM installations i
            CROSS JOIN LATERAL jsonb_array_elements(i.data::jsonb -> 'facts' -> 'modules') AS m
            CROSS JOIN LATERAL jsonb_each(m) AS fact
            CROSS JOIN LATERAL jsonb_each(CASE WHEN jsonb_typeof(fact.value) = 'object' THEN fact.value END) AS item
            LEFT JOIN LATERAL jsonb_each(CASE WHEN jsonb_typeof(item.value) = 'object' THEN item.value END) AS subitem ON true
            WHERE m ->> 'module' = 'nethvoice'
                AND starts_with(fact.key, 'nethvoice_')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days'
        ");
        DB::statement('CREATE INDEX ON nethvoice_fact_breakdowns (installation_id, module_id)');
        DB::statement('CREATE INDEX ON nethvoice_fact_breakdowns (fact, item)');

        $metabaseUser = config('metabase.username');
        DB::statement("GRANT SELECT ON nethvoice_fact_breakdowns TO $metabaseUser");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS nethvoice_fact_breakdowns');
    }
};
