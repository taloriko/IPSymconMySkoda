<?php

declare(strict_types=1);

require __DIR__ . '/runtime_invariants.php';

// Skoda documents no key format, so only impossible values (copy errors) are
// rejected locally. Documented API key problem types are reported clearly.
$vin = 'TMBJC7NY0N0000001';
$token = 'test-token-only-0123456789abcdef';

$plausibility = static function (string $vinValue, string $tokenValue) use ($m): string {
    $m->properties['VIN'] = $vinValue;
    $m->properties['APIToken'] = $tokenValue;
    return invoke($m, 'configurationProblem');
};

check($plausibility($vin, $token) === '', 'A plausible VIN and token are accepted.');
check($plausibility(' tmbjc7ny0n0000001 ', "  $token\n") === '', 'Lower-case VIN and surrounding whitespace are tolerated.');
check(str_contains($plausibility('', $token), 'Enter the VIN'), 'A missing VIN is named.');
check(str_contains($plausibility('TMBJC7NY0N000000', $token), '16 characters'), 'A short VIN reports its length.');
check(str_contains($plausibility('TMBJC7NY0N000000O', $token), 'without I, O and Q'), 'Letters not allowed in a VIN are rejected.');
check(str_contains($plausibility($vin, ''), 'Enter the API token'), 'A missing token is named.');
check(str_contains($plausibility($vin, 'X-API-Key: ' . $token), 'X-API-Key'), 'A pasted header name is rejected.');
check(str_contains($plausibility($vin, 'Bearer ' . $token), 'Bearer'), 'A pasted Bearer prefix is rejected.');
check(str_contains($plausibility($vin, '"' . $token . '"'), 'quotation marks'), 'Quoted tokens are rejected.');
check(str_contains($plausibility($vin, "test-token\nonly-0123456789abcdef"), 'line breaks'), 'Inner line breaks are rejected (no header injection).');
check(str_contains($plausibility($vin, 'test token only 0123456789abcdef'), 'spaces'), 'Inner spaces are rejected.');
check(str_contains($plausibility($vin, 'test-token-ÄÖÜ-0123456789abcdef'), 'not possible'), 'Non-ASCII characters are rejected.');
check(str_contains($plausibility($vin, $vin), 'contains a VIN'), 'A VIN in the token field is rejected.');
check(str_contains($plausibility($vin, 'short-token'), 'too short (11 characters)'), 'A short token reports its length.');

// ApplyChanges reports the concrete reason, not only the generic status.
$m->properties['VIN'] = $vin;
$m->properties['APIToken'] = 'Bearer ' . $token;
$m->ApplyChanges();
check($m->status === 201, 'An implausible token keeps the instance unconfigured.');
check(str_contains(invoke($m, 'connectionFeedbackCaption'), 'Bearer'), 'The connection area names the concrete problem.');

// Documented API key problems map to the configuration status 201.
$problem = static fn (int $status, string $type): array => [
    'ok' => false, 'status' => $status, 'headers' => [], 'raw' => '', 'curlError' => '',
    'json' => $type === '' ? null : ['type' => 'https://public.api.connect.skoda-auto.cz/problems/' . $type, 'title' => 'x']
];
foreach ([
    [401, 'api-key-expired', 201, 'expired'],
    [403, 'api-key-not-authorized', 201, 'does not cover this VIN'],
    [401, '', 201, 'rejected'],
    [403, 'other-problem', 202, 'HTTP 403'],
    [500, '', 202, 'HTTP 500'],
    [429, '', 203, 'HTTP 429'],
] as [$status, $type, $expectedStatus, $text]) {
    $m->status = 102;
    invoke($m, 'setApiError', $problem($status, $type));
    check($m->status === $expectedStatus, "HTTP $status $type sets instance status $expectedStatus.");
    check(str_contains($m->ReadAttributeString('LastError'), $text), "HTTP $status $type is explained.");
}

echo 'Credential plausibility tests passed (' . $GLOBALS['checks'] . " total checks).\n";
