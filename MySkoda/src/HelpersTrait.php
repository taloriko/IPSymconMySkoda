<?php

declare(strict_types=1);

trait MySkodaHelpersTrait
{
    private function configurationValid(): bool
    {
        return $this->configurationProblem() === '';
    }

    /**
     * Translated reason why VIN or API token cannot be used, or '' if both are
     * plausible. Skoda does not document a key format, so the token check only
     * rejects what can never be a working X-API-Key value (typical copy errors).
     */
    private function configurationProblem(): string
    {
        $vin = $this->configuredVin();
        if ($vin === '') {
            return $this->Translate('Enter the VIN (17 characters) and the API token, then apply the configuration.');
        }
        if (!$this->isVinValid($vin)) {
            return sprintf(
                $this->Translate('The VIN is invalid: it needs exactly 17 letters and digits without I, O and Q (entered: %d characters).'),
                strlen($vin)
            );
        }

        $token = trim($this->ReadPropertyString('APIToken'));
        if ($token === '') {
            return $this->Translate('Enter the API token from the MySkoda app (Profile -> Smart Home -> Create key).');
        }
        if (preg_match('/^(x-api-key\s*:|bearer\s)/i', $token) === 1) {
            return $this->Translate('Enter only the key itself, without "X-API-Key:" or "Bearer".');
        }
        if (preg_match('/^["\'].*["\']$/s', $token) === 1) {
            return $this->Translate('Enter the API token without quotation marks.');
        }
        if (preg_match('/\s/u', $token) === 1) {
            return $this->Translate('The API token contains spaces or line breaks. Copy it again from the MySkoda app.');
        }
        if (preg_match('/^[\x21-\x7E]+$/', $token) !== 1) {
            return $this->Translate('The API token contains characters that are not possible in an API key. Copy it again from the MySkoda app.');
        }
        if (strtoupper($token) === $vin || $this->isVinValid(strtoupper($token))) {
            return $this->Translate('The API token field contains a VIN. Enter the API key from the MySkoda app instead.');
        }
        if (strlen($token) < self::MIN_API_TOKEN_LENGTH) {
            return sprintf(
                $this->Translate('The API token is too short (%d characters). Copy the complete key from the MySkoda app.'),
                strlen($token)
            );
        }
        return '';
    }

    /**
     * Normalized VIN from the instance configuration (upper case, trimmed).
     */
    private function configuredVin(): string
    {
        return strtoupper(trim($this->ReadPropertyString('VIN')));
    }

    /**
     * Public API path for the configured vehicle, optionally with a sub-path
     * such as "charging/start".
     */
    private function vehicleApiPath(string $suffix = ''): string
    {
        $path = '/api/v1/vehicles/' . rawurlencode($this->configuredVin());
        $suffix = trim($suffix, '/');
        return $suffix === '' ? $path : $path . '/' . $suffix;
    }

    /**
     * Identifies the configured credentials. Used to reset state that belongs
     * to a previous vehicle or API key; the token itself is never stored.
     */
    private function configurationFingerprint(): string
    {
        return hash('sha256', $this->configuredVin() . '|' . trim($this->ReadPropertyString('APIToken')));
    }

    /**
     * Last successfully received API envelope ({"vehicle": ..., "errors": ...}).
     */
    private function storedVehicleEnvelope(): array
    {
        $raw = json_decode($this->ReadAttributeString('RawData'), true);
        return is_array($raw) ? $raw : [];
    }

    private function storedVehicle(): array
    {
        $vehicle = $this->storedVehicleEnvelope()['vehicle'] ?? null;
        return is_array($vehicle) ? $vehicle : [];
    }

    private function isVinValid(string $vin): bool
    {
        return preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin) === 1;
    }

    private function path(mixed $data, string $path, mixed $default = null): mixed
    {
        $current = $data;
        foreach (explode('.', $path) as $part) {
            if (!is_array($current) || !array_key_exists($part, $current)) {
                return $default;
            }
            $current = $current[$part];
        }
        return $current;
    }

    private function pathHasValue(array $data, string $path): bool
    {
        $sentinel = new stdClass();
        $value = $this->path($data, $path, $sentinel);
        return $value !== $sentinel && $value !== null;
    }

    private function firstPath(array $data, array $paths): mixed
    {
        foreach ($paths as $path) {
            $sentinel = new stdClass();
            $value = $this->path($data, $path, $sentinel);
            if ($value !== $sentinel && $value !== null) {
                return $value;
            }
        }
        return null;
    }

    private function vehicleOperationAvailable(string $wanted): bool
    {
        return $this->vehicleOperation($wanted) !== null;
    }

    private function vehicleOperations(): array
    {
        $vehicle = $this->storedVehicle();
        $receivedVin = strtoupper(trim((string) ($vehicle['vin'] ?? '')));
        $configuredVin = $this->configuredVin();
        if ($receivedVin !== '' && $configuredVin !== '' && $receivedVin !== $configuredVin) {
            return [];
        }
        $operations = $this->path(
            $vehicle,
            'operations',
            $this->path($vehicle, 'remoteOperations', [])
        );
        if (!is_array($operations)) {
            return [];
        }

        return $operations;
    }

    private function vehicleOperation(string $wanted): ?array
    {
        foreach ($this->vehicleOperations() as $operation) {
            $name = is_array($operation)
                ? ($operation['name'] ?? $operation['operationId'] ?? '')
                : $operation;
            if (is_string($name) && $name !== '' && strcasecmp($name, $wanted) === 0) {
                return is_array($operation) ? $operation : ['name' => $name];
            }
        }
        return null;
    }

    private function vehicleOperationParameterNames(string $operationName): array
    {
        $parameters = $this->vehicleOperation($operationName)['vehicleDependentParameters'] ?? [];
        if (!is_array($parameters)) {
            return [];
        }

        $names = [];
        foreach ($parameters as $parameter) {
            // The official contract uses objects. Accept strings from older
            // cached responses as well, without inferring unadvertised fields.
            $name = is_array($parameter) ? ($parameter['name'] ?? null) : $parameter;
            if (is_string($name) && $name !== '' && !in_array($name, $names, true)) {
                $names[] = $name;
            }
        }
        return $names;
    }

    private function vehicleOperationRequiresSpin(string $operationName): bool
    {
        $requiresSpin = $this->vehicleOperation($operationName)['requiresSpin'] ?? null;
        // Keep the established heating requirement for cached responses that
        // predate requiresSpin. Never treat the string "false" as true.
        return is_bool($requiresSpin)
            ? $requiresSpin
            : strcasecmp($operationName, 'startAuxiliaryHeating') === 0;
    }

    private function operationSpinAvailable(string $operationName): bool
    {
        return !$this->vehicleOperationRequiresSpin($operationName)
            || trim($this->ReadPropertyString('SPIN')) !== '';
    }

    private function anyVehicleOperationRequiresSpin(): bool
    {
        foreach ($this->vehicleOperations() as $operation) {
            $name = is_array($operation) ? ($operation['name'] ?? $operation['operationId'] ?? '') : $operation;
            if (is_string($name) && $name !== '' && $this->vehicleOperationRequiresSpin($name)) {
                return true;
            }
        }
        return false;
    }

    private function toTimestamp(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $timestamp = strtotime((string) $value);
        return $timestamp === false ? 0 : $timestamp;
    }

    private function setIfExists(string $ident, mixed $value): void
    {
        $id = @$this->GetIDForIdent($ident);
        if ($id !== false && IPS_VariableExists($id)) {
            $this->safeSetVehicleValue($ident, $value);
        }
    }
    private function safeSetVehicleValue(string $ident, mixed $value): void
    {
        try {
            $this->SetValue($ident, $value);
        } catch (Throwable $error) {
            $this->LogMessage(sprintf('MySkoda: variable %s: %s', $ident, $error->getMessage()), KL_WARNING);
        }
    }
}
