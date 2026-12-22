<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const VIEWS = [
        'nethvoice_trunks_by_tech',
        'nethvoice_trunks_by_provider',
        'nethvoice_devices_by_type',
        'nethvoice_physical_devices_by_vendor',
        'nethvoice_physical_devices_by_model',
        'nethvoice_proxy_installations',
    ];

    /**
     * Add the module id, to tell apart the instances installed on the same cluster.
     */
    public function up(): void
    {
        $this->recreateViews(", m ->> 'id' AS module_id");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->recreateViews();
    }

    private function recreateViews(string $moduleId = ''): void
    {
        foreach (array_reverse(self::VIEWS) as $view) {
            DB::statement("DROP MATERIALIZED VIEW $view");
        }

        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_trunks_by_tech AS
            SELECT i.id AS installation_id, kv.key AS tech, kv.value::int AS trunk_count $moduleId
            FROM installations i,
                LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m,
                LATERAL jsonb_each_text(m -> 'nethvoice_trunks_by_tech') AS kv
            WHERE m ->> 'module' = 'nethvoice'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days'
                AND jsonb_typeof(m -> 'nethvoice_trunks_by_tech') = 'object';
        ");
        DB::statement('CREATE INDEX ON nethvoice_trunks_by_tech (tech)');

        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_trunks_by_provider AS
            SELECT i.id AS installation_id, kv.key AS provider, kv.value::int AS trunk_count $moduleId
            FROM installations i,
                LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m,
                LATERAL jsonb_each_text(m -> 'nethvoice_trunks_by_provider') AS kv
            WHERE m ->> 'module' = 'nethvoice'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days'
                AND jsonb_typeof(m -> 'nethvoice_trunks_by_provider') = 'object';
        ");
        DB::statement('CREATE INDEX ON nethvoice_trunks_by_provider (provider)');

        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_devices_by_type AS
            SELECT i.id AS installation_id, kv.key AS device_type, kv.value::int AS device_count $moduleId
            FROM installations i,
                LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m,
                LATERAL jsonb_each_text(m -> 'nethvoice_devices_by_type') AS kv
            WHERE m ->> 'module' = 'nethvoice'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days'
                AND jsonb_typeof(m -> 'nethvoice_devices_by_type') = 'object';
        ");
        DB::statement('CREATE INDEX ON nethvoice_devices_by_type (device_type)');

        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_physical_devices_by_vendor AS
            SELECT i.id AS installation_id, kv.key AS vendor, kv.value::int AS device_count $moduleId
            FROM installations i,
                LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m,
                LATERAL jsonb_each_text(m -> 'nethvoice_physical_devices_by_vendor') AS kv
            WHERE m ->> 'module' = 'nethvoice'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days'
                AND jsonb_typeof(m -> 'nethvoice_physical_devices_by_vendor') = 'object';
        ");
        DB::statement('CREATE INDEX ON nethvoice_physical_devices_by_vendor (vendor)');

        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_physical_devices_by_model AS
            SELECT i.id AS installation_id, kv.key AS model, kv.value::int AS device_count $moduleId
            FROM installations i,
                LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m,
                LATERAL jsonb_each_text(m -> 'nethvoice_physical_devices_by_model') AS kv
            WHERE m ->> 'module' = 'nethvoice'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days'
                AND jsonb_typeof(m -> 'nethvoice_physical_devices_by_model') = 'object';
        ");
        DB::statement('CREATE INDEX ON nethvoice_physical_devices_by_model (model)');

        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_proxy_installations AS
            SELECT
                i.id AS installation_id,
                i.country_id,
                c.code AS country_code,
                i.updated_at,
                m ->> 'version' AS module_version
                $moduleId
            FROM installations i
            LEFT JOIN countries c ON i.country_id = c.id,
                LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m
            WHERE m ->> 'module' = 'nethvoice-proxy'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days';
        ");
        DB::statement('CREATE INDEX ON nethvoice_proxy_installations (module_version)');
        DB::statement('CREATE INDEX ON nethvoice_proxy_installations (updated_at)');
        DB::statement('CREATE INDEX ON nethvoice_proxy_installations (country_code)');

        $metabaseUser = config('metabase.username');
        foreach (self::VIEWS as $view) {
            DB::statement("GRANT SELECT ON $view TO $metabaseUser");
        }
    }
};
