<?php

declare(strict_types=1);

// The fixtures use the object-based operation metadata documented by API 1.3.0.
// All command transport is replaced locally; no credentials or vehicle are used.
require __DIR__ . '/runtime_invariants.php';

function api13Rejects(Closure $operation, string $message): void
{
    try {
        $operation();
    } catch (InvalidArgumentException | RuntimeException $error) {
        check($error->getMessage() !== '', $message . ': a useful error is required.');
        return;
    }
    throw new RuntimeException($message);
}

function api13StoreVehicle(MySkodaTestHost $module, array $vehicle): void
{
    $module->WriteAttributeString('RawData', json_encode(['vehicle' => $vehicle], JSON_THROW_ON_ERROR));
}

$m = new MySkoda();
$m->InstanceID = 91;
$m->Create();
$m->properties['VIN'] = 'TMBJC7NY0N0000001';
$m->properties['SPIN'] = '1234';
$m->properties['EnableRemote'] = true;
$vehicle = [
    'vin' => 'TMBJC7NY0N0000001',
    'charging' => ['settings' => ['maxChargeCurrentAc' => 'REDUCED', 'maxChargeCurrentAcAmpere' => 10]],
    'auxiliaryHeating' => ['state' => 'OFF', 'targetTemperature' => ['value' => 21, 'unit' => 'CELSIUS']],
    'operations' => [
        ['name' => 'setChargingCurrent', 'requiresSpin' => false, 'vehicleDependentParameters' => [['name' => 'chargingCurrent']]],
        ['name' => 'startAuxiliaryHeating', 'requiresSpin' => true, 'vehicleDependentParameters' => [['name' => 'targetTemperature'], ['name' => 'startMode']]],
        ['name' => 'stopAuxiliaryHeating', 'requiresSpin' => false, 'vehicleDependentParameters' => []]
    ]
];
api13StoreVehicle($m, $vehicle);

check(invoke($m, 'vehicleOperationAvailable', 'setChargingCurrent'), 'Object operation metadata exposes the charging-current operation.');
check(invoke($m, 'vehicleOperationParameterNames', 'startAuxiliaryHeating') === ['targetTemperature', 'startMode'],
    'Parameter objects are decoded by their names.');
check(invoke($m, 'auxiliaryHeatingStartBody', '1234', 23.0, 'VENTILATION') === [
    'spin' => '1234', 'targetTemperature' => ['value' => 23.0, 'unit' => 'CELSIUS'], 'startMode' => 'VENTILATION'
], 'Object-based optional heating parameters reach the request body.');

check(invoke($m, 'vehicleOperationRequiresSpin', 'startAuxiliaryHeating') === true, 'The operation advertises its PIN requirement.');
check(invoke($m, 'vehicleOperationRequiresSpin', 'stopAuxiliaryHeating') === false, 'Stopping auxiliary heating does not need a PIN.');
check(invoke($m, 'commandBodyWithSpin', 'startAuxiliaryHeating', ['startMode' => 'HEATING']) === [
    'startMode' => 'HEATING', 'spin' => '1234'
], 'A required PIN is added without removing command parameters.');
check(invoke($m, 'commandBodyWithSpin', 'stopAuxiliaryHeating', null) === null, 'Bodyless operations remain bodyless when no PIN is needed.');
check(invoke($m, 'commandBodyWithSpin', 'setChargingCurrent', ['chargingCurrent' => 'MAXIMUM', 'spin' => 'old']) === [
    'chargingCurrent' => 'MAXIMUM'
], 'Unneeded PIN fields are not sent.');
$m->properties['SPIN'] = '';
api13Rejects(fn () => invoke($m, 'commandBodyWithSpin', 'startAuxiliaryHeating', []), 'Required but missing PIN must reject the command.');
$vehicle['operations'][1]['requiresSpin'] = false;
api13StoreVehicle($m, $vehicle);
check(invoke($m, 'vehicleOperationRequiresSpin', 'startAuxiliaryHeating') === false, 'An explicit false requirement overrides the legacy heating fallback.');
unset($vehicle['operations'][1]['requiresSpin']);
api13StoreVehicle($m, $vehicle);
check(invoke($m, 'vehicleOperationRequiresSpin', 'startAuxiliaryHeating') === true, 'Metadata without requiresSpin retains the known heating requirement.');
check(invoke($m, 'vehicleOperationRequiresSpin', 'startCharging') === false, 'Other legacy commands do not acquire a guessed PIN requirement.');
$m->properties['SPIN'] = '1234';

check(invoke($m, 'chargingCurrentParameter') === 'chargingCurrent', 'The vehicle selects the mode request field.');
check(invoke($m, 'chargingCurrentBody', ' reduced ') === ['chargingCurrent' => 'REDUCED'], 'Charging-current mode input is normalized.');
check(invoke($m, 'chargingCurrentBody', 'MAXIMUM') === ['chargingCurrent' => 'MAXIMUM'], 'The body contains exactly the advertised mode field.');
foreach (['', 'AUTO', '16', 10] as $invalid) {
    api13Rejects(fn () => invoke($m, 'chargingCurrentBody', $invalid), 'Invalid current mode must not be sent.');
}

$vehicle['operations'][0]['vehicleDependentParameters'] = [['name' => 'maxChargingCurrentAmpere']];
api13StoreVehicle($m, $vehicle);
check(invoke($m, 'chargingCurrentParameter') === 'maxChargingCurrentAmpere', 'The ampere request field differs from the readback field.');
foreach ([5, 10, 13, 32] as $ampere) {
    check(invoke($m, 'chargingCurrentBody', $ampere) === ['maxChargingCurrentAmpere' => $ampere], 'Every documented ampere value is accepted.');
}
foreach ([0, 6, 16, 31, 33, -5, '10', 'MAXIMUM'] as $invalid) {
    api13Rejects(fn () => invoke($m, 'chargingCurrentBody', $invalid), 'Unsupported ampere values or the wrong type must be rejected.');
}

// Old cached string entries remain tolerated, but the canonical fixture uses objects.
$vehicle['operations'][0]['vehicleDependentParameters'] = ['chargingCurrent', ['name' => 'chargingCurrent'], ['name' => 'futureField'], null, 42, []];
api13StoreVehicle($m, $vehicle);
check(invoke($m, 'chargingCurrentParameter') === 'chargingCurrent', 'Duplicate and unknown metadata do not change the supported current parameter.');
foreach ([[], [['name' => 'futureField']], [['name' => 'chargingCurrent'], ['name' => 'maxChargingCurrentAmpere']]] as $parameters) {
    $vehicle['operations'][0]['vehicleDependentParameters'] = $parameters;
    api13StoreVehicle($m, $vehicle);
    check(invoke($m, 'chargingCurrentParameter') === null, 'Empty, unknown, or ambiguous capabilities cannot select a request format.');
    api13Rejects(fn () => invoke($m, 'chargingCurrentBody', 'MAXIMUM'), 'Missing current capability must never be guessed from available readback fields.');
}
unset($vehicle['operations'][0]['vehicleDependentParameters']);
api13StoreVehicle($m, $vehicle);
check(invoke($m, 'chargingCurrentParameter') === null, 'An absent parameter list blocks current changes.');

// Existing display variables are retained; only the matching control is enabled.
$vehicle['operations'][0]['vehicleDependentParameters'] = [['name' => 'chargingCurrent']];
api13StoreVehicle($m, $vehicle);
invoke($m, 'ensureVehicleVariables', $vehicle);
invoke($m, 'updatePublicApiValuesFromRawData');
invoke($m, 'applyActions');
$modeId = $m->GetIDForIdent('MaxChargeCurrentAC');
$ampereId = $m->GetIDForIdent('APIChargingSettingsMaxChargeCurrentAcAmpere');
check($modeId !== false && $ampereId !== false, 'Existing current readback identifiers are used.');
check($GLOBALS['objects'][$modeId]['Action'] === true && $GLOBALS['objects'][$ampereId]['Action'] === false,
    'Mode support enables only the mode control.');
$vehicle['operations'][0]['vehicleDependentParameters'] = [['name' => 'maxChargingCurrentAmpere']];
api13StoreVehicle($m, $vehicle);
invoke($m, 'applyActions');
check($GLOBALS['objects'][$modeId]['Action'] === false && $GLOBALS['objects'][$ampereId]['Action'] === true,
    'Ampere support enables only the ampere control.');
$vehicle['operations'][0]['requiresSpin'] = true;
$m->properties['SPIN'] = '';
api13StoreVehicle($m, $vehicle);
invoke($m, 'applyActions');
check($GLOBALS['objects'][$ampereId]['Action'] === false, 'Missing required PIN disables the affected current control.');
check($GLOBALS['objects'][$ampereId]['Presentation']['PRESENTATION'] === VARIABLE_PRESENTATION_VALUE_PRESENTATION,
    'A disabled ampere control uses a value presentation when its required PIN is missing.');
$vehicle['operations'][1]['requiresSpin'] = false;
api13StoreVehicle($m, $vehicle);
invoke($m, 'applyActions');
check($GLOBALS['objects'][$m->GetIDForIdent('AuxiliaryHeating')]['Action'] === true, 'Heating without a PIN requirement remains controllable without configured PIN.');
$vehicle['operations'][0]['vehicleDependentParameters'] = [];
unset($vehicle['charging']['settings']);
api13StoreVehicle($m, $vehicle);
invoke($m, 'updatePublicApiValuesFromRawData');
invoke($m, 'applyActions');
check($GLOBALS['objects'][$modeId]['Action'] === false && $GLOBALS['objects'][$ampereId]['Action'] === false,
    'Temporary unavailable capabilities disable both current actions.');
check($m->GetValue('MaxChargeCurrentAC') === 'REDUCED' && $m->GetValue('APIChargingSettingsMaxChargeCurrentAcAmpere') === 10,
    'Missing charging settings preserve previously received current values.');
check($m->GetIDForIdent('MaxChargeCurrentAC') === $modeId && $m->GetIDForIdent('APIChargingSettingsMaxChargeCurrentAcAmpere') === $ampereId,
    'No current variable is replaced when its capability changes.');

// Persisted presentation fixtures cover typed variables and the older upgrade
// from a generic, dynamically discovered ampere variable. User overrides remain
// separate from that one known module-generated custom presentation.
$legacyAmpere = ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'ICON' => 'bolt', 'SUFFIX' => ' A', 'DIGITS' => 0];
$legacyMode = ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'ICON' => 'bolt', 'COLOR' => -1,
    'OPTIONS' => json_encode([
        ['Value' => 'MAXIMUM', 'Caption' => 'Maximum', 'IconActive' => true, 'IconValue' => 'bolt', 'ColorActive' => false, 'ColorValue' => -1],
        ['Value' => 'REDUCED', 'Caption' => 'Reduced', 'IconActive' => true, 'IconValue' => 'gauge', 'ColorActive' => false, 'ColorValue' => -1],
        ['Value' => 'UNKNOWN', 'Caption' => 'Unknown', 'IconActive' => true, 'IconValue' => 'circle-question', 'ColorActive' => false, 'ColorValue' => -1]
    ], JSON_THROW_ON_ERROR)];
$genericValue = ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION];
$userAmpere = array_replace($legacyAmpere, ['DIGITS' => 1]);
$migrationCases = [
    ['typed mode', false, $legacyMode, [], true],
    ['typed ampere', true, $legacyAmpere, [], true],
    ['previous dynamic ampere upgrade', true, $genericValue, $legacyAmpere, true],
    ['custom ampere precision', true, $genericValue, $userAmpere, false],
    ['explicit typed ampere override', true, $legacyAmpere, $legacyAmpere, false],
    ['custom mode icon', false, $legacyMode, ['PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION, 'ICON' => 'gauge'], false]
];
foreach ($migrationCases as $index => [$label, $ampere, $systemPresentation, $customPresentation, $shouldMigrate]) {
    $migration = new MySkoda();
    $migration->InstanceID = 93 + $index;
    $migration->Create();
    $migration->properties['VIN'] = 'TMBJC7NY0N0000001';
    $ident = $ampere ? 'APIChargingSettingsMaxChargeCurrentAcAmpere' : 'MaxChargeCurrentAC';
    $parameter = $ampere ? 'maxChargingCurrentAmpere' : 'chargingCurrent';
    $method = $ampere ? 'RegisterVariableInteger' : 'RegisterVariableString';
    $migration->$method($ident, 'My saved current name', $systemPresentation, 777);
    $id = $migration->GetIDForIdent($ident);
    $migration->SetValue($ident, $ampere ? 13 : 'REDUCED');
    $GLOBALS['objects'][$id]['ObjectIcon'] = 'user-icon';
    $GLOBALS['objects'][$id]['VariableCustomPresentation'] = $customPresentation;
    $GLOBALS['objects'][$id]['Presentation'] = $customPresentation !== [] ? $customPresentation : $systemPresentation;
    $preservedKeys = array_flip(['ParentID', 'ObjectIdent', 'ObjectType', 'ObjectName', 'ObjectPosition', 'ObjectIcon', 'VariableType', 'Value']);
    $before = array_intersect_key($GLOBALS['objects'][$id], $preservedKeys);
    $beforePresentation = $GLOBALS['objects'][$id]['Presentation'];
    $migrationVehicle = ['vin' => 'TMBJC7NY0N0000001', 'operations' => [
        ['name' => 'setChargingCurrent', 'requiresSpin' => false, 'vehicleDependentParameters' => [['name' => $parameter]]]
    ]];
    api13StoreVehicle($migration, $migrationVehicle);
    invoke($migration, 'ensurePublicApiVariables', $migrationVehicle);
    $afterPresentation = $GLOBALS['objects'][$id]['Presentation'];
    if ($shouldMigrate) {
        check($afterPresentation['PRESENTATION'] === VARIABLE_PRESENTATION_ENUMERATION, $label . ': legacy module presentation becomes an input selection.');
        check(array_column(json_decode($afterPresentation['OPTIONS'], true, 512, JSON_THROW_ON_ERROR), 'Value') === ($ampere ? [5, 10, 13, 32] : ['REDUCED', 'MAXIMUM']),
            $label . ': selection contains exactly the writable API values.');
    } else {
        check($afterPresentation === $beforePresentation, $label . ': user presentation remains unchanged.');
    }
    check($migration->GetIDForIdent($ident) === $id && array_intersect_key($GLOBALS['objects'][$id], $preservedKeys) === $before,
        $label . ': ID, name, position, icon, type and value are preserved.');
    check($GLOBALS['objects'][$id]['Action'] === true, $label . ': the supported current action is enabled.');
    $metadataWrites = $GLOBALS['metadataWrites'];
    invoke($migration, 'ensurePublicApiVariables', $migrationVehicle);
    check($GLOBALS['metadataWrites'] === $metadataWrites, $label . ': repeated refresh does not rewrite presentation metadata.');
    $migrationVehicle['operations'][0]['vehicleDependentParameters'] = [];
    api13StoreVehicle($migration, $migrationVehicle);
    invoke($migration, 'ensurePublicApiVariables', $migrationVehicle);
    check($GLOBALS['objects'][$id]['Action'] === false && array_intersect_key($GLOBALS['objects'][$id], $preservedKeys) === $before,
        $label . ': disappearing capabilities disable the action while preserving ID and value.');
    check($shouldMigrate
        ? $GLOBALS['objects'][$id]['Presentation']['PRESENTATION'] === VARIABLE_PRESENTATION_VALUE_PRESENTATION
        : $GLOBALS['objects'][$id]['Presentation'] === $beforePresentation,
        $label . ': unavailable controls use value presentation while user overrides are retained.');
    $migrationVehicle['operations'][0]['vehicleDependentParameters'] = [['name' => $parameter]];
    api13StoreVehicle($migration, $migrationVehicle);
    invoke($migration, 'applyActions');
    check($GLOBALS['objects'][$id]['Action'] === true && $GLOBALS['objects'][$id]['Presentation'] === $afterPresentation,
        $label . ': returned capability restores the selection without changing user presentation.');
    $migration->properties['EnableRemote'] = false;
    invoke($migration, 'applyActions');
    check($GLOBALS['objects'][$id]['Action'] === false && ($shouldMigrate
        ? $GLOBALS['objects'][$id]['Presentation']['PRESENTATION'] === VARIABLE_PRESENTATION_VALUE_PRESENTATION
        : $GLOBALS['objects'][$id]['Presentation'] === $beforePresentation),
        $label . ': disabling remote control retains readable values and user overrides.');
    $migration->properties['EnableRemote'] = true;
    invoke($migration, 'applyActions');
    check($GLOBALS['objects'][$id]['Action'] === true && $GLOBALS['objects'][$id]['Presentation'] === $afterPresentation,
        $label . ': enabling remote control restores the applicable presentation.');
    $migrationVehicle['operations'][0]['requiresSpin'] = true;
    api13StoreVehicle($migration, $migrationVehicle);
    invoke($migration, 'applyActions');
    check($GLOBALS['objects'][$id]['Action'] === false && ($shouldMigrate
        ? $GLOBALS['objects'][$id]['Presentation']['PRESENTATION'] === VARIABLE_PRESENTATION_VALUE_PRESENTATION
        : $GLOBALS['objects'][$id]['Presentation'] === $beforePresentation),
        $label . ': a missing required PIN switches only module-managed controls to value presentation.');
    $migration->properties['SPIN'] = '1234';
    invoke($migration, 'applyActions');
    check($GLOBALS['objects'][$id]['Action'] === true && $GLOBALS['objects'][$id]['Presentation'] === $afterPresentation
        && array_intersect_key($GLOBALS['objects'][$id], $preservedKeys) === $before,
        $label . ': supplying the required PIN restores the selection without changing metadata or value.');
    if ($shouldMigrate) {
        $userEditedPresentation = array_replace($afterPresentation, ['ICON' => 'user-icon']);
        $GLOBALS['objects'][$id]['VariableCustomPresentation'] = $userEditedPresentation;
        $GLOBALS['objects'][$id]['Presentation'] = $userEditedPresentation;
        $migration->properties['EnableRemote'] = false;
        invoke($migration, 'applyActions');
        $migration->properties['EnableRemote'] = true;
        invoke($migration, 'applyActions');
        check($GLOBALS['objects'][$id]['Presentation'] === $userEditedPresentation,
            $label . ': later user edits release a previously module-managed presentation.');
    }
}

foreach ([false, true] as $ampere) {
    $new = new MySkoda();
    $new->InstanceID = $ampere ? 100 : 99;
    $new->Create();
    $new->properties['VIN'] = 'TMBJC7NY0N0000001';
    $new->properties['EnableRemote'] = false;
    $ident = $ampere ? 'APIChargingSettingsMaxChargeCurrentAcAmpere' : 'MaxChargeCurrentAC';
    $parameter = $ampere ? 'maxChargingCurrentAmpere' : 'chargingCurrent';
    $settings = $ampere ? ['maxChargeCurrentAcAmpere' => 10] : ['maxChargeCurrentAc' => 'MAXIMUM'];
    $newVehicle = ['vin' => 'TMBJC7NY0N0000001', 'charging' => ['settings' => $settings], 'operations' => [
        ['name' => 'setChargingCurrent', 'requiresSpin' => false, 'vehicleDependentParameters' => [['name' => $parameter]]]
    ]];
    api13StoreVehicle($new, $newVehicle);
    invoke($new, 'updatePublicApiValuesFromRawData');
    $id = $new->GetIDForIdent($ident);
    $value = $new->GetValue($ident);
    check($GLOBALS['objects'][$id]['Action'] === false
        && $GLOBALS['objects'][$id]['VariablePresentation']['PRESENTATION'] === VARIABLE_PRESENTATION_VALUE_PRESENTATION
        && $GLOBALS['objects'][$id]['Presentation']['PRESENTATION'] === VARIABLE_PRESENTATION_VALUE_PRESENTATION,
        'New current variables are created as readable values while remote control is disabled.');
    $new->properties['EnableRemote'] = true;
    invoke($new, 'applyActions');
    check($GLOBALS['objects'][$id]['Action'] === true && $GLOBALS['objects'][$id]['Presentation']['PRESENTATION'] === VARIABLE_PRESENTATION_ENUMERATION,
        'New current variables switch to selections once remote control is enabled.');
    $new->properties['EnableRemote'] = false;
    invoke($new, 'applyActions');
    check($new->GetIDForIdent($ident) === $id && $new->GetValue($ident) === $value
        && $GLOBALS['objects'][$id]['Action'] === false
        && $GLOBALS['objects'][$id]['Presentation']['PRESENTATION'] === VARIABLE_PRESENTATION_VALUE_PRESENTATION,
        'Disabling remote control again preserves new current variables and their displayed values.');
}

// Real command methods with an in-memory HTTP boundary verify routing, errors,
// and optimistic rollback independently of the standalone Symcon host.
class Api13CommandHost extends MySkodaTestHost
{
    use MySkodaCommandTrait;
    use MySkodaApiTrait;
    use MySkodaHelpersTrait;

    public array $requests = [];
    public int $responseStatus = 202;
    public bool $requestAllowed = true;

    private function canRequest(bool $userAction): bool { return $this->requestAllowed; }
    private function absorbHeaders(array $headers): void {}
    private function setApiError(array $response, bool $connectionError = true): void
    {
        $this->WriteAttributeString('LastError', 'HTTP ' . $response['status']);
    }
    private function request(string $method, string $path, ?array $body = null, bool $withApiKey = true): array
    {
        $this->requests[] = ['method' => $method, 'path' => $path, 'body' => $body];
        return ['ok' => $this->responseStatus >= 200 && $this->responseStatus < 300,
            'status' => $this->responseStatus, 'headers' => [], 'json' => null, 'raw' => '', 'error' => ''];
    }
}

$h = new Api13CommandHost();
$h->InstanceID = 92;
$h->properties = $m->properties;
$h->attributes = $m->attributes;
$h->properties['SPIN'] = '1234';
$vehicle['operations'][0] = ['name' => 'setChargingCurrent', 'requiresSpin' => false, 'vehicleDependentParameters' => [['name' => 'chargingCurrent']]];
api13StoreVehicle($h, $vehicle);
check($h->SetChargingCurrent('MAXIMUM') === true, 'The script API works without a display variable.');
check($h->requests[0] === [
    'method' => 'PUT', 'path' => '/api/v1/vehicles/TMBJC7NY0N0000001/charging/current',
    'body' => ['chargingCurrent' => 'MAXIMUM']
], 'The current command uses the documented method, endpoint and single-field body.');
check($h->ReadAttributeString('LastCommandResult') === 'accepted', 'HTTP 202 is accepted.');

$h->RegisterVariableString('MaxChargeCurrentAC', 'Mode', [], 250);
$h->RegisterVariableInteger('APIChargingSettingsMaxChargeCurrentAcAmpere', 'Ampere', [], 255);
$h->SetValue('MaxChargeCurrentAC', 'REDUCED');
$h->SetValue('APIChargingSettingsMaxChargeCurrentAcAmpere', 10);
foreach ([403, 429] as $status) {
    $h->responseStatus = $status;
    check($h->SetChargingCurrent('MAXIMUM') === false, 'Rejected current requests report failure.');
    check($h->GetValue('MaxChargeCurrentAC') === 'REDUCED', 'Rejected requests roll back the displayed mode.');
    check($h->ReadAttributeString('LastCommandResult') === 'rejected', 'Failure status is visible to the caller.');
}
$count = count($h->requests);
check($h->SetChargingCurrent('AUTO') === false, 'Invalid script mode is rejected.');
check($h->SetMaxChargingCurrent(10) === false, 'An ampere request cannot target a mode-only vehicle.');
check(count($h->requests) === $count, 'Invalid commands consume no HTTP request.');

$vehicle['operations'][0]['vehicleDependentParameters'] = [['name' => 'maxChargingCurrentAmpere']];
api13StoreVehicle($h, $vehicle);
$h->responseStatus = 202;
check($h->SetMaxChargingCurrent(13) === true, 'The ampere script API accepts documented values.');
check(end($h->requests)['body'] === ['maxChargingCurrentAmpere' => 13], 'Ampere commands use the request name, not the readback name.');
check($h->GetValue('APIChargingSettingsMaxChargeCurrentAcAmpere') === 13, 'Accepted ampere commands update the existing value.');
$h->RequestAction('APIChargingSettingsMaxChargeCurrentAcAmpere', 32);
check(end($h->requests)['body'] === ['maxChargingCurrentAmpere' => 32], 'Symcon actions reach the same ampere command.');
$count = count($h->requests);
$h->requestAllowed = false;
check($h->SetMaxChargingCurrent(5) === false, 'The local API waiting period blocks scripts as well.');
check(count($h->requests) === $count && $h->GetValue('APIChargingSettingsMaxChargeCurrentAcAmpere') === 32,
    'The waiting period causes no request and keeps the accepted value.');
$h->requestAllowed = true;
$h->properties['EnableRemote'] = false;
check($h->SetMaxChargingCurrent(5) === false, 'Disabling remote control also blocks the new script API.');
check(count($h->requests) === $count, 'Disabled remote control causes no request.');
$h->properties['EnableRemote'] = true;
$vehicle['operations'][0]['requiresSpin'] = true;
api13StoreVehicle($h, $vehicle);
$h->properties['SPIN'] = '';
check($h->SetMaxChargingCurrent(5) === false && count($h->requests) === $count, 'A required missing PIN blocks the actual command before transport.');
$h->properties['SPIN'] = '4321';
check($h->SetMaxChargingCurrent(5) === true, 'The command proceeds once its required PIN is available.');
check(end($h->requests)['body'] === ['maxChargingCurrentAmpere' => 5, 'spin' => '4321'], 'PIN metadata applies to the actual command body.');

$vehicle['operations'] = [
    ['name' => 'startActiveVentilation', 'requiresSpin' => true, 'vehicleDependentParameters' => []],
    ['name' => 'stopAuxiliaryHeating', 'requiresSpin' => false, 'vehicleDependentParameters' => []]
];
api13StoreVehicle($h, $vehicle);
check($h->StartVentilation() === true, 'Simple commands also honor their advertised PIN requirement.');
check(end($h->requests) === [
    'method' => 'POST', 'path' => '/api/v1/vehicles/TMBJC7NY0N0000001/active-ventilation/start', 'body' => ['spin' => '4321']
], 'Simple command routing passes the matching operation name to the PIN policy.');
check($h->StopAuxiliaryHeating() === true && end($h->requests)['body'] === null,
    'A stop operation without a PIN requirement keeps its documented empty request body.');

$vehicle['operations'] = [];
api13StoreVehicle($h, $vehicle);
$count = count($h->requests);
check($h->SetMaxChargingCurrent(10) === false && count($h->requests) === $count,
    'Removing an operation prevents commands even when old current variables remain.');

$vehicle['operations'] = [['name' => 'setChargingCurrent', 'requiresSpin' => false,
    'vehicleDependentParameters' => [['name' => 'maxChargingCurrentAmpere']]]];
$vehicle['vin'] = 'TMBJC7NY0N0000002';
api13StoreVehicle($h, $vehicle);
check($h->SetMaxChargingCurrent(10) === false && count($h->requests) === $count,
    'Cached capabilities belonging to another VIN cannot authorize a current command.');

echo 'API 1.3.0 contract tests passed (' . $GLOBALS['checks'] . " total checks).\n";
