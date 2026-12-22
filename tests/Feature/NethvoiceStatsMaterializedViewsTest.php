<?php

use App\Jobs\RefreshNethvoiceStatsMaterializedViews;
use App\Models\Installation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class)->group('nethvoice-stats');

it('exposes the scalar facts as columns of nethvoice_installations', function () {
    $installation = Installation::factory()->nethserver()->withNethvoice([
        'nethvoice_ai_text_to_speech_characters_current_month' => 958,
        'nethvoice_ai_text_to_speech_monthly_limit' => null,
        'nethvoice_voice_agents_minutes_last_30d' => 12.5,
        'nethvoice_chat_enabled' => true,
        'nethvoice_authentication_method' => 'password',
    ])->create();

    RefreshNethvoiceStatsMaterializedViews::dispatchSync();

    $row = DB::table('nethvoice_installations')->where('installation_id', $installation->id)->sole();

    expect($row->module_id)->toBe('nethvoice1')
        ->and($row->country_code)->toBe($installation->country->code)
        ->and($row->ai_text_to_speech_characters_current_month)->toBe(958)
        ->and($row->ai_text_to_speech_monthly_limit)->toBeNull()
        ->and((float) $row->voice_agents_minutes_last_30d)->toBe(12.5)
        ->and($row->chat_enabled)->toBeTrue()
        ->and($row->authentication_method)->toBe('password');
});

it('leaves the facts an older NethVoice does not send empty', function () {
    $installation = Installation::factory()->nethserver()->withNethvoice(['nethvoice_users_count' => 10])->create();

    RefreshNethvoiceStatsMaterializedViews::dispatchSync();

    $row = DB::table('nethvoice_installations')->where('installation_id', $installation->id)->sole();

    expect($row->chat_enabled)->toBeNull()
        ->and($row->admins_count)->toBeNull();
});

it('unnests the object facts into nethvoice_fact_breakdowns', function () {
    $installation = Installation::factory()->nethserver()->withNethvoice([
        'nethvoice_users_count' => 8,
        'nethvoice_chat_messages_last_30d' => ['direct' => 4, 'group' => 0],
        'nethvoice_rebranding_surfaces' => ['cti' => true, 'admin_ui' => false],
        'nethvoice_users_by_origin' => ['normal' => ['ui' => 7], 'admin' => ['csv' => 1]],
        'nethvoice_nethlink_by_os_type' => [],
        'nethvoice_integration_tokens_by_type' => null,
    ])->create();

    RefreshNethvoiceStatsMaterializedViews::dispatchSync();

    $rows = DB::table('nethvoice_fact_breakdowns')
        ->where('installation_id', $installation->id)
        ->orderBy('fact')->orderBy('item')->orderBy('subitem')
        ->get()
        ->map(fn ($row) => [$row->fact, $row->item, $row->subitem, (float) $row->value])
        ->all();

    expect($rows)->toBe([
        ['chat_messages_last_30d', 'direct', null, 4.0],
        ['chat_messages_last_30d', 'group', null, 0.0],
        ['rebranding_surfaces', 'admin_ui', null, 0.0],
        ['rebranding_surfaces', 'cti', null, 1.0],
        ['users_by_origin', 'admin', 'csv', 1.0],
        ['users_by_origin', 'normal', 'ui', 7.0],
    ]);
});

it('keeps the NethVoice instances of the same cluster apart', function (string $view) {
    $facts = [
        'nethvoice_trunks_by_tech' => ['pjsip' => 1],
        'nethvoice_trunks_by_provider' => ['generic' => 1],
        'nethvoice_devices_by_type' => ['physical' => 1],
        'nethvoice_physical_devices_by_vendor' => ['Yealink' => 1],
        'nethvoice_physical_devices_by_model' => ['T46' => 1],
    ];
    $installation = Installation::factory()->nethserver()
        ->withNethvoice($facts)
        ->withNethvoice(['id' => 'nethvoice2', ...$facts])
        ->create();

    RefreshNethvoiceStatsMaterializedViews::dispatchSync();

    $moduleIds = DB::table($view)->where('installation_id', $installation->id)->distinct()->orderBy('module_id')->pluck('module_id');

    expect($moduleIds->all())->toBe(['nethvoice1', 'nethvoice2']);
})->with([
    'nethvoice_installations',
    'nethvoice_trunks_by_tech',
    'nethvoice_trunks_by_provider',
    'nethvoice_devices_by_type',
    'nethvoice_physical_devices_by_vendor',
    'nethvoice_physical_devices_by_model',
    'nethvoice_fact_breakdowns',
]);

it('exposes the module id of the NethVoice proxy', function () {
    $installation = Installation::factory()->nethserver()
        ->withNethvoice(['id' => 'nethvoice-proxy1', 'module' => 'nethvoice-proxy'])
        ->create();

    RefreshNethvoiceStatsMaterializedViews::dispatchSync();

    expect(DB::table('nethvoice_proxy_installations')->where('installation_id', $installation->id)->sole()->module_id)
        ->toBe('nethvoice-proxy1');
});
