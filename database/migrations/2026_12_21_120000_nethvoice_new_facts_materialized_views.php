<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds the facts that NethVoice sends since the new administration:
     * - their numbers, booleans and strings as columns of nethvoice_installations;
     * - every object fact (counts by type, provider, status...) as rows of
     *   nethvoice_fact_breakdowns, so new keys need no migration.
     *
     * nethvoice_installations is recreated, which drops the aggregate views
     * that read from it: they are recreated unchanged.
     */
    public function up(): void
    {
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS nethvoice_installations CASCADE');

        // ========================================================
        // nethvoice_installations
        // One row per nethvoice module installation (last 7 days).
        // ========================================================
        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_installations AS
            SELECT
                i.id                                                            AS installation_id,
                i.country_id,
                c.code                                                          AS country_code,
                i.updated_at,
                m ->> 'version'                                                 AS module_version,
                (i.data::jsonb -> 'facts' -> 'cluster' ->> 'subscription')      AS subscription,

                -- counts
                (m ->> 'nethvoice_users_count')::int                            AS users_count,
                (m ->> 'nethvoice_trunks_count')::int                           AS trunks_count,
                (m ->> 'nethvoice_inbound_routes_count')::int                   AS inbound_routes_count,
                (m ->> 'nethvoice_outbound_routes_count')::int                  AS outbound_routes_count,
                (m ->> 'nethvoice_ivr_count')::int                              AS ivr_count,
                (m ->> 'nethvoice_queues_count')::int                           AS queues_count,
                (m ->> 'nethvoice_ringgroups_count')::int                       AS ringgroups_count,
                (m ->> 'nethvoice_cqr_count')::int                              AS cqr_count,
                (m ->> 'nethvoice_calls_last_24h')::int                         AS calls_last_24h,
                (m ->> 'nethvoice_total_calls')::int                            AS total_calls,
                (m ->> 'nethvoice_cti_profiles_count')::int                     AS cti_profiles_count,
                (m ->> 'nethvoice_cti_groups_count')::int                       AS cti_groups_count,
                (m ->> 'nethvoice_cti_users_count')::int                        AS cti_users_count,
                (m ->> 'nethvoice_cti_2fa_enabled_count')::int                  AS cti_2fa_enabled_count,
                (m ->> 'nethvoice_streaming_count')::int                        AS streaming_count,
                (m ->> 'nethvoice_paramurl_count')::int                         AS paramurl_count,
                (m ->> 'nethvoice_announcements_count')::int                    AS announcements_count,
                (m ->> 'nethvoice_offhour_count')::int                          AS offhour_count,
                (m ->> 'nethvoice_customer_cards_count')::int                   AS customer_cards_count,
                (m ->> 'nethvoice_nethlink_active_count')::int                  AS nethlink_active_count,
                (m ->> 'nethvoice_devices_count')::int                          AS devices_count,
                (m -> 'nethvoice_devices_by_type' ->> 'mobile')::int            AS mobile_devices_count,
                (m -> 'nethvoice_devices_by_type' ->> 'webrtc')::int            AS webrtc_devices_count,
                (m -> 'nethvoice_devices_by_type' ->> 'physical')::int          AS physical_devices_count,
                (m -> 'nethvoice_devices_by_type' ->> 'nethlink')::int          AS nethlink_devices_count,

                -- booleans
                (m ->> 'nethvoice_hotel_enabled')::boolean                      AS hotel_enabled,
                (m ->> 'nethvoice_ai_call_summary_enabled')::boolean            AS ai_call_summary_enabled,
                (m ->> 'nethvoice_ai_call_transcription_enabled')::boolean      AS ai_call_transcription_enabled,
                (m ->> 'nethvoice_ai_voicemail_transcription_enabled')::boolean AS ai_voicemail_transcription_enabled,
                (m ->> 'nethvoice_subscription_enabled')::boolean               AS subscription_enabled,

                -- new-wizard counts
                (m ->> 'nethvoice_admin_users_count')::int                                 AS admin_users_count,
                (m ->> 'nethvoice_admins_count')::int                                      AS admins_count,
                (m ->> 'nethvoice_admins_active_last_30d')::int                            AS admins_active_last_30d,
                (m ->> 'nethvoice_admins_two_factor_required_count')::int                  AS admins_two_factor_required_count,
                (m ->> 'nethvoice_admins_two_factor_enabled_count')::int                   AS admins_two_factor_enabled_count,
                (m ->> 'nethvoice_api_keys_count')::int                                    AS api_keys_count,
                (m ->> 'nethvoice_api_keys_used_last_30d')::int                            AS api_keys_used_last_30d,
                (m ->> 'nethvoice_mobile_users_count')::int                                AS mobile_users_count,
                (m ->> 'nethvoice_mobile_app_users_count')::int                            AS mobile_app_users_count,
                (m ->> 'nethvoice_mobile_app_users_with_calls_last_14d')::int              AS mobile_app_users_with_calls_last_14d,
                (m ->> 'nethvoice_physical_phones_count')::int                             AS physical_phones_count,
                (m ->> 'nethvoice_physical_phones_registered')::int                        AS physical_phones_registered,
                (m ->> 'nethvoice_door_phones_count')::int                                 AS door_phones_count,
                (m ->> 'nethvoice_customer_card_templates_custom_count')::int              AS customer_card_templates_custom_count,
                (m ->> 'nethvoice_chat_users_count')::int                                  AS chat_users_count,
                (m ->> 'nethvoice_chat_active_users_last_30d')::int                        AS chat_active_users_last_30d,
                (m ->> 'nethvoice_chat_group_rooms_count')::int                            AS chat_group_rooms_count,
                (m ->> 'nethvoice_chat_push_users_count')::int                             AS chat_push_users_count,
                (m ->> 'nethvoice_legacy_wizard_active_last_30d')::int                     AS legacy_wizard_active_last_30d,
                (m ->> 'nethvoice_legacy_wizard_last_used_days_ago')::int                  AS legacy_wizard_last_used_days_ago,
                (m ->> 'nethvoice_setup_step')::int                                        AS setup_step,
                (m ->> 'nethvoice_ai_text_to_speech_users_count')::int                     AS ai_text_to_speech_users_count,
                (m ->> 'nethvoice_ai_text_to_speech_characters_current_month')::int        AS ai_text_to_speech_characters_current_month,
                (m ->> 'nethvoice_ai_text_to_speech_characters_previous_month')::int       AS ai_text_to_speech_characters_previous_month,
                (m ->> 'nethvoice_ai_text_to_speech_active_users_current_month')::int      AS ai_text_to_speech_active_users_current_month,
                (m ->> 'nethvoice_ai_text_to_speech_active_users_previous_month')::int     AS ai_text_to_speech_active_users_previous_month,
                (m ->> 'nethvoice_ai_text_to_speech_monthly_limit')::int                   AS ai_text_to_speech_monthly_limit,
                (m ->> 'nethvoice_ai_text_to_speech_user_monthly_limit')::int              AS ai_text_to_speech_user_monthly_limit,
                (m ->> 'nethvoice_ai_transcriptions_current_month')::int                   AS ai_transcriptions_current_month,
                (m ->> 'nethvoice_ai_transcriptions_previous_month')::int                  AS ai_transcriptions_previous_month,
                (m ->> 'nethvoice_ai_transcriptions_failed_current_month')::int            AS ai_transcriptions_failed_current_month,
                (m ->> 'nethvoice_ai_transcriptions_failed_previous_month')::int           AS ai_transcriptions_failed_previous_month,
                (m ->> 'nethvoice_ai_transcribed_minutes_current_month')::numeric          AS ai_transcribed_minutes_current_month,
                (m ->> 'nethvoice_ai_transcribed_minutes_previous_month')::numeric         AS ai_transcribed_minutes_previous_month,
                (m ->> 'nethvoice_ai_summaries_current_month')::int                        AS ai_summaries_current_month,
                (m ->> 'nethvoice_ai_summaries_previous_month')::int                       AS ai_summaries_previous_month,
                (m ->> 'nethvoice_voice_agents_count')::int                                AS voice_agents_count,
                (m ->> 'nethvoice_voice_agents_enabled_count')::int                        AS voice_agents_enabled_count,
                (m ->> 'nethvoice_voice_agents_published_count')::int                      AS voice_agents_published_count,
                (m ->> 'nethvoice_voice_agents_routes_count')::int                         AS voice_agents_routes_count,
                (m ->> 'nethvoice_voice_agents_tools_count')::int                          AS voice_agents_tools_count,
                (m ->> 'nethvoice_voice_agents_runs_last_30d')::int                        AS voice_agents_runs_last_30d,
                (m ->> 'nethvoice_voice_agents_minutes_last_30d')::numeric                 AS voice_agents_minutes_last_30d,

                -- new-wizard booleans
                (m ->> 'nethvoice_admin_ui_enabled')::boolean                              AS admin_ui_enabled,
                (m ->> 'nethvoice_alerts_enabled')::boolean                                AS alerts_enabled,
                (m ->> 'nethvoice_chat_enabled')::boolean                                  AS chat_enabled,
                (m ->> 'nethvoice_video_gateway_enabled')::boolean                         AS video_gateway_enabled,
                (m ->> 'nethvoice_rebranding_active')::boolean                             AS rebranding_active,
                (m ->> 'nethvoice_setup_completed')::boolean                               AS setup_completed,
                (m ->> 'nethvoice_voice_agents_enabled')::boolean                          AS voice_agents_enabled,
                (m ->> 'nethvoice_ai_text_to_speech_available')::boolean                   AS ai_text_to_speech_available,

                -- strings
                m ->> 'nethvoice_user_domain_type'                             AS user_domain_type,
                m ->> 'nethvoice_user_domain_location'                         AS user_domain_location,
                m ->> 'nethvoice_authentication_method'                                    AS authentication_method,
                m ->> 'nethvoice_setup_completed_by'                                       AS setup_completed_by

            FROM installations i
            LEFT JOIN countries c ON i.country_id = c.id,
                LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m
            WHERE m ->> 'module' = 'nethvoice'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days';
        ");
        DB::statement('CREATE INDEX ON nethvoice_installations (installation_id)');
        DB::statement('CREATE INDEX ON nethvoice_installations (module_version)');
        DB::statement('CREATE INDEX ON nethvoice_installations (updated_at)');
        DB::statement('CREATE INDEX ON nethvoice_installations (users_count)');
        DB::statement('CREATE INDEX ON nethvoice_installations (calls_last_24h)');
        DB::statement('CREATE INDEX ON nethvoice_installations (inbound_routes_count)');
        DB::statement('CREATE INDEX ON nethvoice_installations (cqr_count)');
        DB::statement('CREATE INDEX ON nethvoice_installations (country_code)');
        DB::statement('CREATE INDEX ON nethvoice_installations (subscription)');

        // ========================================================
        // nethvoice_fact_breakdowns
        // One row per key of every nethvoice_* object fact, such as
        // nethvoice_chat_messages_last_30d -> direct, group.
        // Nested objects (nethvoice_users_by_origin) fill subitem.
        // Booleans count as 1 and 0.
        // ========================================================
        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_fact_breakdowns AS
            SELECT installation_id, fact, item, subitem,
                CASE jsonb_typeof(value)
                    WHEN 'number' THEN (value #>> '{}')::numeric
                    WHEN 'boolean' THEN CASE WHEN value = 'true'::jsonb THEN 1 ELSE 0 END
                END AS value
            FROM (
                SELECT i.id AS installation_id, substr(f.key, 11) AS fact, kv.key AS item, NULL::text AS subitem, kv.value
                FROM installations i,
                    LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m,
                    LATERAL jsonb_each(m) AS f,
                    LATERAL jsonb_each(CASE WHEN jsonb_typeof(f.value) = 'object' THEN f.value ELSE '{}'::jsonb END) AS kv
            WHERE m ->> 'module' = 'nethvoice'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days'
                AND f.key LIKE 'nethvoice\\_%'
                    AND jsonb_typeof(kv.value) <> 'object'
                UNION ALL
                SELECT i.id, substr(f.key, 11), kv.key, sub.key, sub.value
                FROM installations i,
                    LATERAL jsonb_array_elements((i.data::jsonb -> 'facts' -> 'modules')) AS m,
                    LATERAL jsonb_each(m) AS f,
                    LATERAL jsonb_each(CASE WHEN jsonb_typeof(f.value) = 'object' THEN f.value ELSE '{}'::jsonb END) AS kv,
                    LATERAL jsonb_each(CASE WHEN jsonb_typeof(kv.value) = 'object' THEN kv.value ELSE '{}'::jsonb END) AS sub
            WHERE m ->> 'module' = 'nethvoice'
                AND jsonb_exists(i.data::jsonb -> 'facts', 'modules')
                AND i.updated_at::date >= NOW()::date - INTERVAL '7 days'
                AND f.key LIKE 'nethvoice\\_%'
            ) t;
        ");
        DB::statement('CREATE INDEX ON nethvoice_fact_breakdowns (installation_id)');
        DB::statement('CREATE INDEX ON nethvoice_fact_breakdowns (fact, item)');

        // ========================================================
        // nethvoice_version_stats (pre-aggregated version counts)
        // ========================================================
        DB::statement('
            CREATE MATERIALIZED VIEW nethvoice_version_stats AS
            SELECT
                module_version,
                COUNT(*) AS installation_count
            FROM nethvoice_installations
            GROUP BY module_version
            ORDER BY installation_count DESC;
        ');
        DB::statement('CREATE INDEX ON nethvoice_version_stats (module_version)');

        // ========================================================
        // nethvoice_country_stats (pre-aggregated by country)
        // ========================================================
        DB::statement('
            CREATE MATERIALIZED VIEW nethvoice_country_stats AS
            SELECT
                country_code,
                COUNT(DISTINCT installation_id) AS installation_count
            FROM nethvoice_installations
            WHERE country_code IS NOT NULL
            GROUP BY country_code
            ORDER BY installation_count DESC;
        ');
        DB::statement('CREATE INDEX ON nethvoice_country_stats (country_code)');

        // ========================================================
        // nethvoice_country_subscription_stats (by country & subscription)
        // ========================================================
        DB::statement('
            CREATE MATERIALIZED VIEW nethvoice_country_subscription_stats AS
            SELECT
                country_code,
                subscription,
                COUNT(DISTINCT installation_id) AS installation_count
            FROM nethvoice_installations
            WHERE country_code IS NOT NULL AND subscription IS NOT NULL
            GROUP BY country_code, subscription
            ORDER BY installation_count DESC;
        ');
        DB::statement('CREATE INDEX ON nethvoice_country_subscription_stats (country_code, subscription)');

        // ========================================================
        // nethvoice_device_type_stats (pre-aggregated device stats)
        // ========================================================
        DB::statement("
            CREATE MATERIALIZED VIEW nethvoice_device_type_stats AS
            SELECT
                'average_users'::text AS metric,
                ROUND(AVG(users_count)::numeric, 2) AS value
            FROM nethvoice_installations
            WHERE users_count IS NOT NULL
            UNION ALL
            SELECT 'max_users', MAX(users_count)::numeric FROM nethvoice_installations
            UNION ALL
            SELECT 'average_mobile_devices', ROUND(AVG(mobile_devices_count)::numeric, 2) FROM nethvoice_installations WHERE mobile_devices_count IS NOT NULL
            UNION ALL
            SELECT 'max_mobile_devices', MAX(mobile_devices_count)::numeric FROM nethvoice_installations
            UNION ALL
            SELECT 'average_webrtc_devices', ROUND(AVG(webrtc_devices_count)::numeric, 2) FROM nethvoice_installations WHERE webrtc_devices_count IS NOT NULL
            UNION ALL
            SELECT 'max_webrtc_devices', MAX(webrtc_devices_count)::numeric FROM nethvoice_installations
            UNION ALL
            SELECT 'average_physical_devices', ROUND(AVG(physical_devices_count)::numeric, 2) FROM nethvoice_installations WHERE physical_devices_count IS NOT NULL
            UNION ALL
            SELECT 'max_physical_devices', MAX(physical_devices_count)::numeric FROM nethvoice_installations
            UNION ALL
            SELECT 'average_nethlink_devices', ROUND(AVG(nethlink_devices_count)::numeric, 2) FROM nethvoice_installations WHERE nethlink_devices_count IS NOT NULL
            UNION ALL
            SELECT 'max_nethlink_devices', MAX(nethlink_devices_count)::numeric FROM nethvoice_installations;
        ");

        // ========================================================
        // Grant read access to the Metabase user
        // ========================================================
        $metabaseUser = config('metabase.username');
        foreach (self::VIEWS as $view) {
            DB::statement("GRANT SELECT ON $view TO $metabaseUser;");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS nethvoice_fact_breakdowns');

        // Recreate all the views as the previous migration defined them
        $previous = require database_path('migrations/2026_06_30_120000_nethvoice_stats_materialized_views.php');
        $previous->down();
        $previous->up();
    }

    /**
     * Views created by this migration, ordered so dependencies come before dependents.
     */
    private const VIEWS = [
        'nethvoice_installations',
        'nethvoice_fact_breakdowns',
        'nethvoice_version_stats',
        'nethvoice_country_stats',
        'nethvoice_country_subscription_stats',
        'nethvoice_device_type_stats',
    ];
};
