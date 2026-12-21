<?php

use App\Jobs\RefreshNethvoiceStatsMaterializedViews;
use App\Models\Installation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class)->group('nethvoice-stats');

function nethvoiceInstallation(array $facts): Installation
{
    $installation = Installation::factory()->nethserver()->create();
    $data = $installation->data;
    $data['facts']['modules'] = [array_merge(['module' => 'nethvoice', 'version' => '2.0.0'], $facts)];
    $installation->data = $data;
    $installation->save();

    return $installation;
}

it('adds the new facts as columns of nethvoice_installations', function () {
    $installation = nethvoiceInstallation([
        'nethvoice_ai_text_to_speech_characters_current_month' => 958,
        'nethvoice_ai_text_to_speech_monthly_limit' => null,
        'nethvoice_voice_agents_minutes_last_30d' => 12.5,
        'nethvoice_chat_enabled' => true,
        'nethvoice_authentication_method' => 'password',
    ]);
    $old = nethvoiceInstallation(['nethvoice_users_count' => 10]);

    RefreshNethvoiceStatsMaterializedViews::dispatchSync();

    $rows = DB::table('nethvoice_installations')->get()->keyBy('installation_id');

    expect((int) $rows[$installation->id]->ai_text_to_speech_characters_current_month)->toBe(958)
        ->and($rows[$installation->id]->ai_text_to_speech_monthly_limit)->toBeNull()
        ->and((float) $rows[$installation->id]->voice_agents_minutes_last_30d)->toBe(12.5)
        ->and($rows[$installation->id]->chat_enabled)->toBeTrue()
        ->and($rows[$installation->id]->authentication_method)->toBe('password');

    expect((int) $rows[$old->id]->users_count)->toBe(10)
        ->and($rows[$old->id]->ai_text_to_speech_characters_current_month)->toBeNull();
});

it('unnests the object facts into nethvoice_fact_breakdowns', function () {
    $installation = nethvoiceInstallation([
        'nethvoice_chat_messages_last_30d' => ['direct' => 4, 'group' => 0],
        'nethvoice_rebranding_surfaces' => ['cti' => true, 'admin_ui' => false],
        'nethvoice_users_by_origin' => ['normal' => ['ui' => 7], 'admin' => ['csv' => 1]],
        'nethvoice_nethlink_by_os_type' => [],
    ]);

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
