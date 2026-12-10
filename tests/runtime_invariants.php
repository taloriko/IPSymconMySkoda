<?php

declare(strict_types=1);

// Isolated host double: no Symcon installation, credentials or network required.
if (class_exists('IPSModuleStrict', false)) {
    throw new RuntimeException('Run this test with standalone PHP, not inside Symcon.');
}
$root = dirname(__DIR__);
foreach (['BOOLEAN' => 0, 'INTEGER' => 1, 'FLOAT' => 2, 'STRING' => 3] as $name => $value) {
    define('VARIABLETYPE_' . $name, $value);
}
define('KL_WARNING', 1);
define('KL_ERROR', 2);
foreach (glob($root . '/MySkoda/src/*.php') as $file) {
    preg_match_all('/\bVARIABLE_(?:PRESENTATION|TEMPLATE)_[A-Z_]+\b/', file_get_contents($file), $matches);
    foreach ($matches[0] as $constant) {
        if (!defined($constant)) {
            define($constant, $constant);
        }
    }
}
$GLOBALS['objects'] = [];
$GLOBALS['nextId'] = 1000;
$GLOBALS['metadataWrites'] = 0;
$GLOBALS['checks'] = 0;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    ++$GLOBALS['checks'];
}
function IPS_GetObjectIDByIdent(string $ident, int $parent): int|false
{
    foreach ($GLOBALS['objects'] as $id => $object) {
        if ($object['ParentID'] === $parent && $object['ObjectIdent'] === $ident) {
            return $id;
        }
    }
    return false;
}
function IPS_VariableExists(int $id): bool { return ($GLOBALS['objects'][$id]['ObjectType'] ?? -1) === 2; }
function IPS_GetVariable(int $id): array { return $GLOBALS['objects'][$id]; }
function IPS_GetObject(int $id): array { return $GLOBALS['objects'][$id]; }
function IPS_GetName(int $id): string { return $GLOBALS['objects'][$id]['ObjectName'] ?? 'Test MySkoda'; }
function IPS_GetMedia(int $id): array { return $GLOBALS['objects'][$id]; }
function IPS_SetIcon(int $id, string $icon): void { ++$GLOBALS['metadataWrites']; $GLOBALS['objects'][$id]['ObjectIcon'] = $icon; }
function IPS_SetName(int $id, string $name): void { ++$GLOBALS['metadataWrites']; $GLOBALS['objects'][$id]['ObjectName'] = $name; }
function IPS_SetPosition(int $id, int $position): void { ++$GLOBALS['metadataWrites']; $GLOBALS['objects'][$id]['ObjectPosition'] = $position; }
function IPS_SetVariableCustomPresentation(int $id, array $presentation): void { ++$GLOBALS['metadataWrites']; $GLOBALS['objects'][$id]['VariableCustomPresentation'] = $presentation; $GLOBALS['objects'][$id]['Presentation'] = $presentation; }
function IPS_SetDisabled(int $id, bool $disabled): void { $GLOBALS['objects'][$id]['ObjectIsDisabled'] = $disabled; }
function IPS_GetChildrenIDs(int $id): array { return array_keys(array_filter($GLOBALS['objects'], static fn (array $o): bool => ($o['ParentID'] ?? null) === $id)); }
function IPS_DeleteVariable(int $id): void { throw new RuntimeException('Variable deletion is forbidden in this test.'); }
function GetValue(int $id): mixed { return $GLOBALS['objects'][$id]['Value']; }

class MySkodaTestHost
{
    public int $InstanceID = 10;
    public array $properties = [];
    public array $attributes = [];
    public array $logs = [];
    public int $registrations = 0;
    public int $status = 0;
    public function Create(): void {}
    public function ApplyChanges(): void {}
    public function RegisterPropertyString(string $key, string $value): void { $this->properties[$key] ??= $value; }
    public function RegisterPropertyInteger(string $key, int $value): void { $this->properties[$key] ??= $value; }
    public function RegisterPropertyBoolean(string $key, bool $value): void { $this->properties[$key] ??= $value; }
    public function RegisterAttributeString(string $key, string $value): void { $this->attributes[$key] ??= $value; }
    public function RegisterAttributeInteger(string $key, int $value): void { $this->attributes[$key] ??= $value; }
    public function RegisterAttributeBoolean(string $key, bool $value): void { $this->attributes[$key] ??= $value; }
    public function ReadPropertyString(string $key): string { return $this->properties[$key]; }
    public function ReadPropertyInteger(string $key): int { return $this->properties[$key]; }
    public function ReadPropertyBoolean(string $key): bool { return $this->properties[$key]; }
    public function ReadAttributeString(string $key): string { return $this->attributes[$key]; }
    public function ReadAttributeInteger(string $key): int { return $this->attributes[$key]; }
    public function ReadAttributeBoolean(string $key): bool { return $this->attributes[$key]; }
    public function WriteAttributeString(string $key, string $value): void { $this->attributes[$key] = $value; }
    public function WriteAttributeInteger(string $key, int $value): void { $this->attributes[$key] = $value; }
    public function WriteAttributeBoolean(string $key, bool $value): void { $this->attributes[$key] = $value; }
    public function RegisterTimer(string $ident, int $interval, string $script): void {}
    public function SetTimerInterval(string $ident, int $interval): void {}
    public function SetVisualizationType(int $type): void {}
    public function SetSummary(string $summary): void {}
    public function SetStatus(int $status): void { $this->status = $status; }
    public function UpdateFormField(string $name, string $field, mixed $value): void {}
    public function Translate(string $text): string { return $text; }
    public function SendDebug(string $label, mixed $data, int $format): void {}
    public function LogMessage(string $message, int $severity): void { $this->logs[] = [$message, $severity]; }
    public function GetIDForIdent(string $ident): int|false { return IPS_GetObjectIDByIdent($ident, $this->InstanceID); }
    public function GetValue(string $ident): mixed { return GetValue($this->GetIDForIdent($ident)); }
    public function SetValue(string $ident, mixed $value): void
    {
        $id = $this->GetIDForIdent($ident);
        check($id !== false && IPS_VariableExists($id), 'Value target must be a variable: ' . $ident);
        $valid = match ($GLOBALS['objects'][$id]['VariableType']) {
            0 => is_bool($value), 1 => is_int($value), 2 => is_float($value), 3 => is_string($value)
        };
        check($valid, 'Unexpected value type: ' . $ident);
        $GLOBALS['objects'][$id]['Value'] = $value;
    }
    public function MaintainAction(string $ident, bool $enabled): void
    {
        $id = $this->GetIDForIdent($ident);
        if ($id !== false) { $GLOBALS['objects'][$id]['Action'] = $enabled; }
    }
    private function register(string $ident, string $name, array $presentation, int $position, int $type): void
    {
        check($this->GetIDForIdent($ident) === false, 'Existing variable re-registered: ' . $ident);
        ++$this->registrations;
        $GLOBALS['objects'][$GLOBALS['nextId']++] = [
            'ParentID' => $this->InstanceID, 'ObjectIdent' => $ident, 'ObjectType' => 2,
            'ObjectName' => $name, 'ObjectPosition' => $position, 'ObjectIcon' => '',
            'VariableType' => $type, 'Presentation' => $presentation, 'VariablePresentation' => $presentation, 'VariableCustomPresentation' => [],
            'Value' => match ($type) { 0 => false, 1 => 0, 2 => 0.0, 3 => '' }
        ];
    }
    public function RegisterVariableBoolean(string $ident, string $name, array $presentation, int $position): void { $this->register($ident, $name, $presentation, $position, 0); }
    public function RegisterVariableInteger(string $ident, string $name, array $presentation, int $position): void { $this->register($ident, $name, $presentation, $position, 1); }
    public function RegisterVariableFloat(string $ident, string $name, array $presentation, int $position): void { $this->register($ident, $name, $presentation, $position, 2); }
    public function RegisterVariableString(string $ident, string $name, array $presentation, int $position): void { $this->register($ident, $name, $presentation, $position, 3); }
}
class_alias(MySkodaTestHost::class, 'IPSModuleStrict');
require $root . '/MySkoda/module.php';
function invoke(MySkoda $module, string $method, mixed ...$args): mixed
{
    return (new ReflectionMethod(MySkoda::class, $method))->invoke($module, ...$args);
}
$m = new MySkoda();
$m->Create();
$m->ApplyChanges();
check($m->status === 201, 'An empty configuration must be reported as unconfigured.');
check($m->registrations === 2, 'Only technical base variables exist before vehicle data is received.');
check($m->GetIDForIdent('NewApiFeatures') === false, 'No developer discovery variable.');
check($m->GetIDForIdent('TargetTemperature') === false, 'Vehicle variables are absent before vehicle data is received.');
$m->properties['ShowDetails'] = true;
$m->properties['CreateVINVariables'] = true;
$m->properties['VIN'] = 'TMBJC7NY0N0000001'; // Synthetic syntax-valid fixture, no real vehicle.
$m->ApplyChanges();
check($m->registrations === 24, 'Only technical/detail and VIN variables exist before vehicle data is received.');
check(count($GLOBALS['objects']) === 24, 'No duplicate identifiers.');
check(json_decode($m->GetConfigurationForm(), true) !== null, 'Configuration form must remain valid JSON.');
$form = json_decode($m->GetConfigurationForm(), true);
check($form['elements'][0]['type'] === 'Label', 'Text header appears first without an image.');
check($form['elements'][0]['caption'] === 'MySkoda - Test MySkoda', 'Text header uses the dynamically resolved instance name.');
check(invoke($m, 'vehicleConfigurationMediaId') === false, 'Missing vehicle media falls back to text.');
$identity = ['vehicle' => [
    'vin' => $m->properties['VIN'],
    'name' => 'Enyaq Demo',
    'licensePlate' => 'TEST EV 42'
]];
$m->WriteAttributeString('RawData', json_encode($identity, JSON_THROW_ON_ERROR));
$form = json_decode($m->GetConfigurationForm(), true, 512, JSON_THROW_ON_ERROR);
$caption = $form['elements'][0]['caption'];
check(str_contains($caption, 'Enyaq Demo') && str_contains($caption, 'TEST EV 42'),
    'Matched vehicle name and registration appear in header.');
check(!str_contains($caption, $m->properties['VIN']) && !str_contains($caption, 'FIN'),
    'VIN must never be shown in vehicle header.');

$identity['vehicle']['vin'] = 'OTHER_VEHICLE';
$m->WriteAttributeString('RawData', json_encode($identity, JSON_THROW_ON_ERROR));
$caption = json_decode($m->GetConfigurationForm(), true, 512, JSON_THROW_ON_ERROR)['elements'][0]['caption'];
check(!str_contains($caption, 'Enyaq Demo') && !str_contains($caption, 'TEST EV 42'),
    'Stale data from a different VIN must not appear in the header.');

$m->WriteAttributeString('RawData', '');

check(count(invoke($m, 'optionalVariableOverview')) === 3, 'Three optional categories listed.');
check($m->ReadPropertyBoolean('ShowChargingLocations') === false, 'Saved locations are disabled by default.');

// User-owned metadata must survive repeated configuration and data updates.
foreach ($GLOBALS['objects'] as &$object) {
    $object['ObjectName'] = 'User ' . $object['ObjectIdent'];
    $object['ObjectPosition'] += 5000;
    $object['ObjectIcon'] = '';
    $object['Presentation'] = ['custom' => true];
}
unset($object);
$before = $GLOBALS['objects'];
$writes = $GLOBALS['metadataWrites'];
$m->ApplyChanges();
$m->ApplyChanges();
check($m->registrations === 24, 'Repeated ApplyChanges must not register existing variables.');
check($GLOBALS['metadataWrites'] === $writes, 'Existing metadata must not be written.');
foreach ($before as $id => $old) {
    foreach (['ObjectName', 'ObjectPosition', 'ObjectIcon', 'Presentation'] as $key) {
        check($GLOBALS['objects'][$id][$key] === $old[$key], 'Metadata changed: ' . $old['ObjectIdent'] . '/' . $key);
    }
}
$m->properties['ShowDetails'] = false;
$m->properties['CreateVINVariables'] = false;
$m->properties['EnableRemote'] = false;
$m->ApplyChanges();
check(count($GLOBALS['objects']) === 24, 'Disabling creation options must not delete objects.');
check($m->GetIDForIdent('Climate') === false, 'Unsupported vehicle actions are not created without vehicle data.');
$m->properties['EnableRemote'] = true;
$m->ApplyChanges();
$definition = invoke($m, 'variable', 'LastUpdate', 'Replacement', VARIABLETYPE_BOOLEAN, 1, [], true);
$locked = $m->GetIDForIdent('LastUpdate');
$saved = $GLOBALS['objects'][$locked];
$logCount = count($m->logs);
invoke($m, 'registerVariableOnce', $definition);
check($GLOBALS['objects'][$locked] === $saved, 'Wrong-type existing variables must not be deleted or modified.');
check(count($m->logs) === $logCount + 1, 'A type collision must be reported.');
$GLOBALS['objects'][$locked]['ObjectType'] = 0;
$saved = $GLOBALS['objects'][$locked];
$logCount = count($m->logs);
invoke($m, 'registerVariableOnce', $definition);
check($GLOBALS['objects'][$locked] === $saved, 'Non-variable ident collision must not be modified.');
check(count($m->logs) === $logCount + 1, 'An object collision must be reported.');
$GLOBALS['objects'][$locked]['ObjectType'] = 2;

$vehicle = [
    'vin' => $m->properties['VIN'],
    'airConditioning' => ['state' => 'OFF', 'airConditioningWithoutExternalPower' => true, 'estimatedReachOfTargetTemperatureAt' => '2026-10-03T17:37:47Z', 'targetTemperature' => ['value' => 20.0, 'unit' => 'CELSIUS']],
    'charging' => ['settings' => ['targetStateOfChargeInPercent' => 80, 'preferredChargeMode' => 'MANUAL', 'availableChargeModes' => ['MANUAL'], 'maxChargeCurrentAcAmpere' => 10], 'status' => ['state' => 'CHARGING', 'chargePowerInKw' => 4.2, 'chargingRateInKilometersPerHour' => 20.1696, 'battery' => ['stateOfChargeInPercent' => 71, 'remainingCruisingRangeInMeters' => 321000]]],
    'status' => ['overall' => ['doorsLocked' => 'YES', 'locked' => 'NO', 'reliableLockStatus' => 'UNKNOWN', 'doors' => 'CLOSED', 'windows' => 'OPEN']],
    'odometer' => ['mileageInKm' => 12345]
];
invoke($m, 'ensureVehicleVariables', $vehicle);
invoke($m, 'ensurePublicApiVariables', $vehicle);
invoke($m, 'applyActions');
invoke($m, 'updateCoreValues', $vehicle);
check($m->GetValue('DoorsLocked') === 'YES' && $m->GetValue('Locked') === 'NO', 'Lock API fields remain independent strings.');
check($m->GetValue('WindowsOpen') === 'OPEN' && $m->GetValue('ReliableLockStatus') === 'UNKNOWN', 'Status strings are preserved.');
check($m->GetValue('ChargePower') === 4200.0 && $m->GetValue('Range') === 321, 'Power/range conversions.');
check($m->GetValue('Charging') === true, 'Charging boolean follows confirmed active charging state.');
$m->WriteAttributeString('RawData', json_encode(['vehicle' => $vehicle], JSON_THROW_ON_ERROR));
invoke($m, 'updatePublicApiValuesFromRawData');
check(abs($m->GetValue('APIChargingStatusChargingRateInKilometersPerHour') - 20.1696) < 0.0001, 'Charging rate remains a float.');
check($m->GetValue('APIChargingSettingsAvailableChargeModes') === 'MANUAL', 'Available charging modes are exposed as a readable list.');
check($m->GetValue('APIChargingSettingsMaxChargeCurrentAcAmpere') === 10, 'Maximum AC current is exposed in ampere.');
check(str_contains($m->GetValue('APIAirConditioningEstimatedReachOfTargetTemperatureAt'), '03.10.2026'), 'Estimated target-temperature time is formatted for display.');
check(invoke($m, 'vehicleProvidesValue', 'airConditioning.airConditioningWithoutExternalPower') === true, 'Vehicle-advertised external-power climate setting is detected.');
check($m->GetIDForIdent('PlugConnectionState') === false, 'Missing plug connection state does not create a placeholder.');
check($m->GetIDForIdent('PlugLockState') === false, 'Missing plug lock state does not create a placeholder.');
$vehicle['charging']['status']['plugConnectionState'] = 'DISCONNECTED';
$vehicle['charging']['status']['plugLockState'] = 'UNLOCKED';
$m->WriteAttributeString('RawData', json_encode(['vehicle' => $vehicle], JSON_THROW_ON_ERROR));
invoke($m, 'updatePublicApiValuesFromRawData');
check($m->GetValue('PlugConnectionState') === 'DISCONNECTED', 'API 1.1 plug connection state is preserved.');
check($m->GetValue('PlugLockState') === 'UNLOCKED', 'API 1.1 plug lock state is preserved.');
unset($vehicle['charging']['status']['state']);
invoke($m, 'updateCoreValues', $vehicle);
check($m->GetValue('Charging') === true, 'Missing charging state must not force Charging to false.');
$m->WriteAttributeString('RawData', json_encode(['vehicle' => $vehicle], JSON_THROW_ON_ERROR));
invoke($m, 'updatePublicApiValuesFromRawData');
$m->WriteAttributeString('LastVehicleResponseRaw', "{\n  \"detail\": \"fixture error\"\n}\n");
$workingData = $m->ReadAttributeString('RawData');
check($m->GetLastVehicleResponseRaw() === "{\n  \"detail\": \"fixture error\"\n}\n", 'Raw response must remain byte-exact.');
check($m->ReadAttributeString('RawData') === $workingData, 'Reading an error response must not replace valid cached data.');

$m->SetValue('TargetSOC', 80);
$ok = invoke($m, 'executeOptimisticCommand', 'TargetSOC', 90, 'Charging limit', function () use ($m): bool {
    check($m->GetValue('TargetSOC') === 90, 'Optimistic value during request.');
    check($m->GetValue('PendingCommands') === 1, 'Pending during request only.');
    return true;
});
check($ok && $m->GetValue('PendingCommands') === 0 && $m->GetValue('TargetSOC') === 90, 'Accepted command keeps desired value.');
check($m->ReadAttributeString('LastCommandResult') === 'accepted', 'Accepted result.');

$m->SetStatus(102);
invoke($m, 'setApiError', [
    'status' => 500,
    'headers' => [],
    'json' => ['detail' => 'Internal Server Error', 'type' => 'about:blank'],
    'curlError' => ''
], false);
check($m->status === 102, 'A failed remote command must not mark an otherwise connected instance as faulty.');
$ok = invoke($m, 'executeOptimisticCommand', 'TargetSOC', 100, 'Charging limit', function () use ($m): bool {
    $m->WriteAttributeString('LastError', 'fixture rejection');
    return false;
});
check(!$ok && $m->GetValue('TargetSOC') === 90 && $m->GetValue('PendingCommands') === 0, 'Rejected command rolls back.');
$ok = invoke($m, 'executeOptimisticCommand', 'TargetSOC', 100, 'Charging limit', static function (): bool {
    throw new RuntimeException('fixture transport error');
});
check(!$ok && $m->GetValue('TargetSOC') === 90 && $m->GetValue('PendingCommands') === 0, 'Exception rolls back and clears pending.');
$m->RequestAction('TargetTemperature', 23.0);
invoke($m, 'updateCoreValues', $vehicle);
check($m->GetValue('TargetTemperature') === 23.0, 'Local temperature selection survives polling while climate is off.');
$vehicle['airConditioning']['state'] = 'ON';
invoke($m, 'updateCoreValues', $vehicle);
check($m->GetValue('TargetTemperature') === 20.0 && !$m->ReadAttributeBoolean('TargetTemperatureOverride'), 'Active climate restores API authority.');

$ops = [['operationId' => 'setChargingLimit', 'method' => 'PUT', 'path' => '/api/v1/vehicles/{vin}/charging/limit', 'requestSchema' => ['properties' => ['targetStateOfChargeInPercent' => ['type' => 'integer']]]]];
$m->WriteAttributeString('OpenApiOperations', json_encode($ops, JSON_THROW_ON_ERROR));
$m->WriteAttributeInteger('OpenApiUpdatedAt', time());
check(invoke($m, 'refreshOpenApi', false) === $ops, 'OpenAPI cache is still usable for commands.');
$operation = invoke($m, 'findOperation', $ops, 'limit');
check(invoke($m, 'buildScalarPayload', $operation, 'limit', 80) === ['targetStateOfChargeInPercent' => 80], 'Charging payload construction.');

// Cached media must not be moved or renamed by regular vehicle polling.
$vehicle['renderUrl'] = 'https://iprenders.blob.core.windows.net/test/fixture.png';
$m->WriteAttributeString('RawData', json_encode(['vehicle' => $vehicle], JSON_THROW_ON_ERROR));
$mediaId = $GLOBALS['nextId']++;
$GLOBALS['objects'][$mediaId] = [
    'ParentID' => $m->InstanceID, 'ObjectIdent' => 'VehicleImage', 'ObjectType' => 5,
    'ObjectName' => 'User image', 'ObjectPosition' => 8765, 'MediaType' => 1, 'MediaIsAvailable' => true,
    'ObjectInfo' => json_encode(['vehicleFingerprint' => hash('sha256', $m->properties['VIN'])], JSON_THROW_ON_ERROR)
];
$saved = $GLOBALS['objects'][$mediaId];
check(invoke($m, 'syncVehicleImage', false) === true, 'Valid image cache should be reused.');
check($GLOBALS['objects'][$mediaId] === $saved, 'Cached image metadata remains unchanged.');
check($GLOBALS['metadataWrites'] === $writes, 'No metadata repair writes after initial creation.');

$vehicle['name'] = 'Enyaq with image';
$vehicle['licensePlate'] = 'TEST M 123';
$m->WriteAttributeString('RawData', json_encode(['vehicle' => $vehicle], JSON_THROW_ON_ERROR));
$form = json_decode($m->GetConfigurationForm(), true, 512, JSON_THROW_ON_ERROR);
$image = $form['elements'][0];
check($image['type'] === 'Image' && $image['mediaID'] === $mediaId, 'Main vehicle image is preferred.');
check($image['center'] === false && $image['width'] === '240px', 'Vehicle image is left-aligned and twice as wide.');
check($form['elements'][1]['type'] === 'Label', 'Vehicle information follows the left-aligned image.');
check(str_contains($form['elements'][1]['caption'], 'Enyaq with image') &&
    str_contains($form['elements'][1]['caption'], 'TEST M 123'), 'Vehicle name and plate are displayed.');
check(!str_contains($form['elements'][1]['caption'], 'FIN'), 'Header must not display the VIN.');

$variantId = $GLOBALS['nextId']++;
$GLOBALS['objects'][$variantId] = [
    'ParentID' => $m->InstanceID, 'ObjectIdent' => 'VehicleImageFront', 'ObjectType' => 5,
    'ObjectName' => 'Vehicle image front', 'ObjectPosition' => 41, 'MediaType' => 1, 'MediaIsAvailable' => true,
    'ObjectInfo' => json_encode(['vehicleFingerprint' => hash('sha256', $m->properties['VIN'])], JSON_THROW_ON_ERROR)
];
$GLOBALS['objects'][$mediaId]['MediaIsAvailable'] = false;
$form = json_decode($m->GetConfigurationForm(), true, 512, JSON_THROW_ON_ERROR);
check($form['elements'][0]['type'] === 'Image' && $form['elements'][0]['mediaID'] === $variantId,
    'First available vehicle image is selected if main image is missing.');
check($form['elements'][0]['center'] === false && $form['elements'][0]['width'] === '240px',
    'Fallback image keeps the same left-aligned sizing.');

$GLOBALS['objects'][$variantId]['MediaIsAvailable'] = false;
$form = json_decode($m->GetConfigurationForm(), true, 512, JSON_THROW_ON_ERROR);
check($form['elements'][0]['type'] === 'Label', 'Header falls back to text when all images are unavailable.');

echo 'Runtime invariants passed (' . $GLOBALS['checks'] . " checks).\n";
