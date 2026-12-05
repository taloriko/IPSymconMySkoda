<?php

declare(strict_types=1);

require __DIR__ . '/runtime_invariants.php';

// Reuse the production variable/helper traits with the real German dictionary.
// The standard runtime host intentionally keeps Translate() as an identity map.
class ChargingStateTextTestHost extends MySkodaTestHost
{
    use MySkodaVariablesTrait;
    use MySkodaHelpersTrait;

    public function Translate(string $text): string
    {
        static $translations = null;
        $translations ??= json_decode(
            file_get_contents(__DIR__ . '/../MySkoda/locale.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        )['translations']['de'];
        return $translations[$text] ?? $text;
    }
}

function chargingTextInvoke(ChargingStateTextTestHost $host, string $method, mixed ...$args): mixed
{
    return (new ReflectionMethod(ChargingStateTextTestHost::class, $method))->invoke($host, ...$args);
}

function chargingTextHost(int $instanceId): ChargingStateTextTestHost
{
    $host = new ChargingStateTextTestHost();
    $host->InstanceID = $instanceId;
    $host->properties['ShowDetails'] = false;
    $host->attributes['ApiKeyExpiresAt'] = 0;
    $host->attributes['RateLimitRemaining'] = 0;
    chargingTextInvoke($host, 'registerVariables');
    return $host;
}

function legacyChargingPresentation(bool $withError = true): array
{
    // Frozen module metadata from 1.10.0; 1.9.8 omitted CHARGING_ERROR.
    $options = [];
    foreach ([
        ['READY_FOR_CHARGING', 'Ladebereit', 'plug-circle-check', 0x22C55E],
        ['CHARGING', 'Laden aktiv', 'bolt', 0x22C55E],
        ['CONSERVING', 'Ladeerhaltung', 'battery-full', 0x22C55E],
        ['CONNECT_CABLE', 'Ladekabel anschließen', 'plug', 0xF59E0B],
        ['CHARGING_INTERRUPTED', 'Laden unterbrochen', 'triangle-exclamation', 0xF59E0B],
        ['CHARGING_ERROR', 'Ladefehler', 'triangle-exclamation', 0xEF4444],
        ['ERROR', 'Fehler', 'circle-exclamation', 0xEF4444],
        ['UNKNOWN', 'Unbekannt', 'circle-question', 0x6B7280]
    ] as [$value, $caption, $icon, $color]) {
        if ($value !== 'CHARGING_ERROR' || $withError) {
            $options[] = [
                'Value' => $value, 'Caption' => $caption,
                'IconActive' => true, 'IconValue' => $icon,
                'ColorActive' => true, 'ColorValue' => $color
            ];
        }
    }
    return [
        'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
        'ICON' => 'plug', 'COLOR' => -1,
        'OPTIONS' => json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    ];
}

$host = chargingTextHost(189);
check($host->GetIDForIdent('ChargingState') === false, 'No charging placeholder without delivered data.');
$vehicle = ['charging' => ['status' => ['state' => 'CHARGING_ERROR']]];
chargingTextInvoke($host, 'ensureVehicleVariables', $vehicle);
$id = $host->GetIDForIdent('ChargingState');
$plain = ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'ICON' => 'plug'];
check(IPS_GetVariable($id)['Presentation'] === $plain, 'New charging state uses plain value presentation.');
check(IPS_GetVariable($id)['VariableType'] === VARIABLETYPE_STRING, 'ChargingState remains a String.');
check(IPS_GetObject($id)['ObjectPosition'] === 330, 'ChargingState remains at position 330.');
check(IPS_GetObject($id)['ObjectName'] === 'Ladestatus', 'German variable name is retained.');
foreach ([
    'READY_FOR_CHARGING' => 'Ladebereit',
    'CHARGING' => 'Laden aktiv',
    'CONSERVING' => 'Ladeerhaltung',
    'CONNECT_CABLE' => 'Ladekabel anschließen',
    'CHARGING_INTERRUPTED' => 'Laden unterbrochen',
    'CHARGING_ERROR' => 'Ladefehler',
    'ERROR' => 'Fehler',
    'UNKNOWN' => 'Unbekannt',
    'FUTURE_CHARGING_STATE' => 'Future Charging State'
] as $code => $expected) {
    $vehicle['charging']['status']['state'] = $code;
    chargingTextInvoke($host, 'updateDetailValues', $vehicle, ['vehicle' => $vehicle]);
    check($host->GetValue('ChargingState') === $expected, 'Display text for ' . $code);
    check($vehicle['charging']['status']['state'] === $code, 'Source API enum remains unchanged.');
}
chargingTextInvoke($host, 'updateDetailValues', [], []);
check($host->GetValue('ChargingState') === 'Future Charging State', 'Missing state retains the last text.');
chargingTextInvoke($host, 'updateDetailValues', ['charging' => ['status' => ['state' => null]]], []);
check($host->GetValue('ChargingState') === 'Future Charging State', 'Null state retains the last text.');

foreach ([false, true] as $withError) {
    $legacy = chargingTextHost($withError ? 191 : 190);
    $legacy->RegisterVariableString('ChargingState', 'Mein Ladestatus', legacyChargingPresentation($withError), 4330);
    $legacy->SetValue('ChargingState', 'CHARGING_ERROR');
    $legacyId = $legacy->GetIDForIdent('ChargingState');
    $GLOBALS['objects'][$legacyId]['ObjectIcon'] = 'battery-full';
    $before = IPS_GetObject($legacyId);
    $writes = $GLOBALS['metadataWrites'];
    $registrations = $legacy->registrations;
    chargingTextInvoke($legacy, 'registerVariables');
    check($legacy->GetIDForIdent('ChargingState') === $legacyId, 'Migration retains the variable ID.');
    check($legacy->registrations === $registrations, 'Migration never re-registers existing variables.');
    check($legacy->GetValue('ChargingState') === 'Ladefehler', 'Cached enum becomes German text without polling.');
    check(IPS_GetVariable($legacyId)['VariableCustomPresentation'] === $plain, 'Legacy module default becomes plain text.');
    foreach (['ObjectName', 'ObjectPosition', 'ObjectIcon', 'VariableType'] as $key) {
        check(IPS_GetObject($legacyId)[$key] === $before[$key], 'Migration preserves ' . $key);
    }
    check($GLOBALS['metadataWrites'] === $writes + 1, 'Only the legacy presentation is written.');
    chargingTextInvoke($legacy, 'registerVariables');
    check($GLOBALS['metadataWrites'] === $writes + 1, 'Repeated migration is idempotent.');
    check($legacy->GetValue('ChargingState') === 'Ladefehler', 'Existing German text is not reinterpreted.');
}

foreach (['custom', 'profile', 'modified_default'] as $case) {
    $custom = chargingTextHost(['custom' => 192, 'profile' => 193, 'modified_default' => 194][$case]);
    $presentation = legacyChargingPresentation();
    if ($case === 'modified_default') {
        $options = json_decode($presentation['OPTIONS'], true, 512, JSON_THROW_ON_ERROR);
        $options[0]['Caption'] = 'Meine Ladebereitschaft';
        $presentation['OPTIONS'] = json_encode($options, JSON_THROW_ON_ERROR);
    }
    $custom->RegisterVariableString('ChargingState', 'Eigener Status', $presentation, 99);
    $customId = $custom->GetIDForIdent('ChargingState');
    if ($case === 'custom') {
        IPS_SetVariableCustomPresentation($customId, ['PRESENTATION' => 'User-defined']);
    } elseif ($case === 'profile') {
        $GLOBALS['objects'][$customId]['VariableCustomProfile'] = 'MyCustomProfile';
    }
    $custom->SetValue('ChargingState', 'CHARGING');
    $before = IPS_GetVariable($customId);
    $writes = $GLOBALS['metadataWrites'];
    chargingTextInvoke($custom, 'registerVariables');
    check($custom->GetValue('ChargingState') === 'Laden aktiv', 'Custom presentation still receives display text.');
    check($GLOBALS['metadataWrites'] === $writes, 'User presentation remains untouched: ' . $case);
    foreach (['VariableCustomPresentation', 'VariablePresentation', 'ObjectName', 'ObjectPosition'] as $key) {
        check(IPS_GetVariable($customId)[$key] === $before[$key], 'User metadata retained: ' . $case . '/' . $key);
    }
}

// Verify the production lifecycle calls migration even with no configured token.
$module = new MySkoda();
$module->InstanceID = 195;
$module->Create();
$module->RegisterVariableString('ChargingState', 'Charging state', $plain, 330);
$module->SetValue('ChargingState', 'CHARGING_ERROR');
$module->ApplyChanges();
check($module->GetValue('ChargingState') === 'Charging error', 'ApplyChanges migrates cached values without a network request.');

echo 'Charging state text regression passed (' . $GLOBALS['checks'] . " checks).\n";
