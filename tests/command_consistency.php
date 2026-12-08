<?php

declare(strict_types=1);

require __DIR__ . '/runtime_invariants.php';

// Command rejections must look the same for every command path, and a rejected
// command must never mark the vehicle connection itself as failed.
class CommandConsistencyHost extends MySkodaTestHost
{
    use MySkodaVariablesTrait, MySkodaCommandTrait {
        MySkodaCommandTrait::registerVariables insteadof MySkodaVariablesTrait;
        MySkodaVariablesTrait::registerVariables as private baseRegisterVariables;
    }
    use MySkodaApiTrait;
    use MySkodaOpenApiTrait;
    use MySkodaHelpersTrait;

    public array $requests = [];
    public array $openApiOperations = [];

    private function canRequest(bool $userAction): bool { return true; }
    private function absorbHeaders(array $headers): void {}
    private function refreshOpenApi(bool $force): array { return $this->openApiOperations; }
    private function request(string $method, string $path, ?array $body = null, bool $withApiKey = true): array
    {
        $this->requests[] = ['method' => $method, 'path' => $path, 'body' => $body];
        return ['ok' => true, 'status' => 202, 'headers' => [], 'json' => null, 'raw' => '', 'curlError' => ''];
    }
}

$c = new CommandConsistencyHost();
$c->InstanceID = 93;
$c->properties = $m->properties;
$c->attributes = $m->attributes;
$c->properties['VIN'] = 'TMBJC7NY0N0000001';
$c->properties['EnableRemote'] = true;
$c->attributes['RawData'] = json_encode(['vehicle' => ['vin' => 'TMBJC7NY0N0000001', 'operations' => []]]);
$c->attributes['AvailableChargeModes'] = json_encode(['MANUAL']);
$c->status = 102;

// Unsupported charge mode: rejected like every other direct command.
$c->attributes['LastCommandResult'] = '';
check($c->SetChargeMode('TIMER') === false, 'An unsupported charge mode is rejected.');
check($c->ReadAttributeString('LastCommandResult') === 'rejected', 'Charge mode rejections set the shared command result.');
check(str_starts_with($c->ReadAttributeString('CommandStatusText'), 'Command rejected: Charging mode'),
    'Charge mode rejections use the shared command status format.');
check($c->requests === [], 'A locally rejected charge mode sends no request.');

// Missing OpenAPI definition: command fails, connection status stays healthy.
$c->RegisterVariableInteger('TargetSOC', 'Charging limit', [], 270);
$c->SetValue('TargetSOC', 80);
check($c->SetChargingLimit(90) === false, 'A missing OpenAPI operation rejects the charging limit.');
check($c->status === 102, 'A missing command definition does not mark the vehicle connection as failed.');
check($c->GetValue('TargetSOC') === 80, 'The optimistic value is rolled back.');
check($c->requests === [], 'No request is sent without an operation definition.');

// Accepted commands are reported as accepted, not as executed in the vehicle.
$c->openApiOperations = [[
    'operationId' => 'setChargingLimit', 'summary' => '', 'method' => 'PUT',
    'path' => '/api/v1/vehicles/{vin}/charging/limit',
    'requestSchema' => ['properties' => ['targetStateOfChargeInPercent' => ['type' => 'integer']]]
]];
check($c->SetChargingLimit(90) === true, 'A discovered operation is sent.');
check(end($c->requests) === [
    'method' => 'PUT', 'path' => '/api/v1/vehicles/TMBJC7NY0N0000001/charging/limit',
    'body' => ['targetStateOfChargeInPercent' => 90]
], 'The shared vehicle path helper builds the documented endpoint.');
check($c->ReadAttributeString('CommandStatusText') === 'Accepted: Charging limit',
    'API acceptance is reported as accepted, not as confirmed execution.');

echo 'Command consistency tests passed (' . $GLOBALS['checks'] . " total checks).\n";
