<?php

declare(strict_types=1);

trait MySkodaPublicApiVariablesTrait
{
    private function publicApiVariableDefinitions(): array
    {
        return [
            'VIN' => ['path' => 'vin', 'definition' => $this->variable('VIN', 'VIN', VARIABLETYPE_STRING, 30, $this->valuePresentation('barcode'))],
            'TargetTemperatureUnit' => ['path' => 'airConditioning.targetTemperature.unit', 'definition' => $this->variable('TargetTemperatureUnit', 'Target temperature unit', VARIABLETYPE_STRING, 130, $this->valuePresentation('temperature-half'))],
            'APIAirConditioningEstimatedReachOfTargetTemperatureAt' => ['path' => 'airConditioning.estimatedReachOfTargetTemperatureAt', 'upgradeDynamic' => true, 'definition' => $this->variable('APIAirConditioningEstimatedReachOfTargetTemperatureAt', 'Estimated target temperature reached at', VARIABLETYPE_STRING, 135, $this->valuePresentation('temperature-half'))],
            'AirConditioningAtUnlock' => ['path' => 'airConditioning.airConditioningAtUnlock', 'definition' => $this->variable('AirConditioningAtUnlock', 'Air conditioning at unlock', VARIABLETYPE_BOOLEAN, 110, $this->booleanYesNoPresentation(true, 'key'))],
            'WindowHeatingEnabled' => ['path' => 'airConditioning.windowHeating.enabled', 'definition' => $this->variable('WindowHeatingEnabled', 'Window heating enabled', VARIABLETYPE_BOOLEAN, 140, $this->booleanYesNoPresentation(true, 'window-maximize'))],
            'WindowHeatingFront' => ['path' => 'airConditioning.windowHeating.front', 'definition' => $this->variable('WindowHeatingFront', 'Front window heating', VARIABLETYPE_STRING, 150, $this->publicApiEnumPresentation('window-maximize', [
                ['OFF', 'Off', 'window-maximize', 0x22C55E],
                ['ON', 'On', 'window-maximize', 0xF59E0B],
                ['INVALID', 'Invalid', 'triangle-exclamation', 0x6B7280],
                ['UNKNOWN', 'Unknown', 'circle-question', 0x6B7280]
            ]))],
            'WindowHeatingRear' => ['path' => 'airConditioning.windowHeating.rear', 'definition' => $this->variable('WindowHeatingRear', 'Rear window heating', VARIABLETYPE_STRING, 160, $this->publicApiEnumPresentation('car-rear', [
                ['OFF', 'Off', 'car-rear', 0x22C55E],
                ['ON', 'On', 'car-rear', 0xF59E0B],
                ['INVALID', 'Invalid', 'triangle-exclamation', 0x6B7280],
                ['UNKNOWN', 'Unknown', 'circle-question', 0x6B7280]
            ]))],
            'AtSavedChargingLocation' => ['path' => 'charging.isVehicleInSavedLocation', 'definition' => $this->variable('AtSavedChargingLocation', 'At saved charging location', VARIABLETYPE_BOOLEAN, 200, $this->booleanYesNoPresentation(true, 'house'))],
            'AutoUnlockPlug' => ['path' => 'charging.settings.autoUnlockPlugWhenCharged', 'definition' => $this->variable('AutoUnlockPlug', 'Automatic plug unlock', VARIABLETYPE_STRING, 210, $this->publicApiEnumPresentation('plug', [
                ['OFF', 'Off', 'lock', -1],
                ['ON', 'On', 'lock-open', 0x22C55E],
                ['PERMANENT', 'Permanent', 'lock-open', 0x22C55E],
                ['UNKNOWN', 'Unknown', 'circle-question', -1]
            ]))],
            'BatteryCareTargetSOC' => ['path' => 'charging.settings.batteryCareModeTargetValueInPercent', 'definition' => $this->variable('BatteryCareTargetSOC', 'Battery care target', VARIABLETYPE_INTEGER, 230, $this->valuePresentation('battery-half', ' %', 0))],
            'BatteryCareMode' => ['path' => 'charging.settings.chargingCareMode', 'definition' => $this->variable('BatteryCareMode', 'Battery care mode', VARIABLETYPE_STRING, 240, $this->publicApiEnumPresentation('shield', [
                ['ACTIVATED', 'Activated', 'shield', 0x22C55E],
                ['DEACTIVATED', 'Deactivated', 'shield', 0xF59E0B],
                ['ACTIVE', 'Activated', 'shield', 0x22C55E],
                ['INACTIVE', 'Deactivated', 'shield', 0xF59E0B],
                ['UNKNOWN', 'Unknown', 'circle-question', -1]
            ]))],
            'MaxChargeCurrentAC' => ['path' => 'charging.settings.maxChargeCurrentAc', 'definition' => $this->variable('MaxChargeCurrentAC', 'Maximum AC charging current', VARIABLETYPE_STRING, 250, $this->chargingCurrentVariablePresentation(false))],
            'APIChargingSettingsMaxChargeCurrentAcAmpere' => ['path' => 'charging.settings.maxChargeCurrentAcAmpere', 'upgradeDynamic' => true, 'definition' => $this->variable('APIChargingSettingsMaxChargeCurrentAcAmpere', 'Maximum AC charging current in ampere', VARIABLETYPE_INTEGER, 255, $this->chargingCurrentVariablePresentation(true))],
            'APIChargingSettingsAvailableChargeModes' => ['path' => 'charging.settings.availableChargeModes', 'upgradeDynamic' => true, 'definition' => $this->variable('APIChargingSettingsAvailableChargeModes', 'Available charging modes', VARIABLETYPE_STRING, 258, $this->valuePresentation('bolt'))],
            'ChargingErrorReason' => ['path' => 'charging.status.chargingErrorReason', 'definition' => $this->variable('ChargingErrorReason', 'Charging error reason', VARIABLETYPE_STRING, 335, $this->publicApiEnumPresentation('triangle-exclamation', [
                ['ERROR_CHARGING_SYSTEM', 'Charging system fault', 'triangle-exclamation', 0xEF4444],
                ['ERROR_LOCK', 'Charging connector lock fault', 'lock', 0xEF4444],
                ['NO_GRID_VOLTAGE', 'No grid voltage', 'plug', 0xEF4444],
                ['UNKNOWN', 'Unknown', 'circle-question', 0x6B7280]
            ]))],
            'PlugConnectionState' => ['path' => 'charging.status.plugConnectionState', 'definition' => $this->variable('PlugConnectionState', 'Plug connection state', VARIABLETYPE_STRING, 312, $this->publicApiEnumPresentation('plug', [
                ['CONNECTED', 'Connected', 'plug-circle-check', 0x22C55E],
                ['DISCONNECTED', 'Disconnected', 'plug', 0x6B7280],
                ['UNKNOWN', 'Unknown', 'circle-question', 0x6B7280]
            ]))],
            'PlugLockState' => ['path' => 'charging.status.plugLockState', 'definition' => $this->variable('PlugLockState', 'Plug lock state', VARIABLETYPE_STRING, 314, $this->publicApiEnumPresentation('lock', [
                ['LOCKED', 'Locked', 'lock', 0x22C55E],
                ['UNLOCKED', 'Unlocked', 'lock-open', 0xF59E0B],
                ['UNKNOWN', 'Unknown', 'circle-question', 0x6B7280]
            ]))],
            'RemainingChargingTime' => ['path' => 'charging.status.remainingTimeToFullyChargedInMinutes', 'definition' => $this->variable('RemainingChargingTime', 'Remaining charging time', VARIABLETYPE_INTEGER, 320, $this->valuePresentation('hourglass-half', ' min', 0))],
            'APIChargingStatusChargingRateInKilometersPerHour' => ['path' => 'charging.status.chargingRateInKilometersPerHour', 'upgradeDynamic' => true, 'definition' => $this->variable('APIChargingStatusChargingRateInKilometersPerHour', 'Charging rate', VARIABLETYPE_FLOAT, 325, $this->valuePresentation('gauge', ' km/h', 1))],

            'FuelLevelPercent' => ['path' => 'fuelStatus.primaryEngineRange.currentFuelLevelInPercent', 'definition' => $this->variable('FuelLevelPercent', 'Fuel level', VARIABLETYPE_INTEGER, 360, $this->valuePresentation('gas-pump', ' %', 0))],
            'PrimaryEngineSOC' => ['path' => 'fuelStatus.primaryEngineRange.currentSoCInPercent', 'definition' => $this->variable('PrimaryEngineSOC', 'Primary engine state of charge', VARIABLETYPE_INTEGER, 370, $this->valuePresentation('gauge', ' %', 0))],
            'FuelRange' => ['path' => 'fuelStatus.primaryEngineRange.remainingRangeInKm', 'definition' => $this->variable('FuelRange', 'Fuel range', VARIABLETYPE_INTEGER, 380, $this->valuePresentation('gas-pump', ' km', 0))],
            'TotalRange' => ['path' => 'fuelStatus.totalRangeInKm', 'definition' => $this->variable('TotalRange', 'Total range', VARIABLETYPE_INTEGER, 390, $this->valuePresentation('route', ' km', 0))],
            'APICarType' => ['path' => 'fuelStatus.carType', 'definition' => $this->variable('APICarType', 'API vehicle type', VARIABLETYPE_STRING, 1300, $this->engineTypePresentation())],
            'APIPrimaryEngineType' => ['path' => 'fuelStatus.primaryEngineRange.engineType', 'definition' => $this->variable('APIPrimaryEngineType', 'API primary engine type', VARIABLETYPE_STRING, 1310, $this->engineTypePresentation())],
            'APISecondaryEngineType' => ['path' => 'fuelStatus.secondaryEngineRange.engineType', 'definition' => $this->variable('APISecondaryEngineType', 'API secondary engine type', VARIABLETYPE_STRING, 1320, $this->engineTypePresentation())],
            'APIAuxiliaryHeatingState' => ['path' => 'auxiliaryHeating.state', 'definition' => $this->variable('APIAuxiliaryHeatingState', 'API auxiliary heating state', VARIABLETYPE_STRING, 1360, $this->publicApiEnumPresentation('fire', [
                ['OFF', 'Off', 'fire', 0x22C55E],
                ['ON', 'On', 'fire', 0xF59E0B],
                ['HEATING', 'Heating', 'fire', 0xF59E0B],
                ['VENTILATION', 'Ventilation', 'fan', 0xF59E0B],
                ['UNKNOWN', 'Unknown', 'circle-question', 0x6B7280]
            ]))],
            'AuxiliaryHeatingDuration' => ['path' => 'auxiliaryHeating.durationInSeconds', 'definition' => $this->variable('AuxiliaryHeatingDuration', 'Auxiliary heating duration', VARIABLETYPE_INTEGER, 1380, $this->valuePresentation('clock', ' min', 0))],
            'APIActiveVentilationState' => ['path' => 'activeVentilation.state', 'definition' => $this->variable('APIActiveVentilationState', 'API active ventilation state', VARIABLETYPE_STRING, 1370, $this->publicApiEnumPresentation('fan', [
                ['OFF', 'Off', 'fan', 0x22C55E],
                ['ON', 'On', 'fan', 0xF59E0B],
                ['UNKNOWN', 'Unknown', 'circle-question', 0x6B7280]
            ]))]
        ];
    }

    private function ensurePublicApiVariables(array $vehicle = []): void
    {
        if ($vehicle === []) {
            return;
        }

        foreach ($this->publicApiVariableDefinitions() as $entry) {
            if ($this->pathHasValue($vehicle, (string) $entry['path'])) {
                $this->registerVariableOnce($entry['definition']);
                if ((bool) ($entry['upgradeDynamic'] ?? false)) {
                    $this->upgradeKnownDynamicApiVariable($entry);
                }
            }
        }

        if (array_key_exists('operations', $vehicle) || array_key_exists('remoteOperations', $vehicle)) {
            $this->registerVariableOnce($this->variable('APIRemoteOperations', 'API remote operations', VARIABLETYPE_STRING, 1350, []));
        }

        if ($this->ReadPropertyBoolean('ShowDetails')) {
            $this->registerVariableOnce($this->variable('APISupportedFeatures', 'API supported features', VARIABLETYPE_STRING, 1330, []));
            if ($this->pathHasValue($vehicle, 'charging.settings.availableChargeModes')) {
                $this->registerVariableOnce($this->variable('APIAvailableChargeModes', 'API available charging modes', VARIABLETYPE_STRING, 1340, []));
            }
        }

        $this->ensureDynamicApiVariables($vehicle);
        $this->applyActions();
    }

    private function chargingCurrentVariablePresentation(bool $ampere): array
    {
        return $this->chargingCurrentControlEnabled($ampere)
            ? $this->chargingCurrentPresentation($ampere)
            : $this->chargingCurrentReadPresentation($ampere);
    }

    private function chargingCurrentReadPresentation(bool $ampere): array
    {
        return $ampere ? $this->valuePresentation('bolt', ' A', 0) : $this->publicApiEnumPresentation('bolt', [
            ['MAXIMUM', 'Maximum', 'bolt', -1],
            ['REDUCED', 'Reduced', 'gauge', -1],
            ['UNKNOWN', 'Unknown', 'circle-question', -1]
        ]);
    }

    private function chargingCurrentPresentation(bool $ampere): array
    {
        $values = $ampere ? [5, 10, 13, 32] : ['REDUCED', 'MAXIMUM'];
        $options = [];
        foreach ($values as $value) {
            $caption = $ampere ? $value . ' A' : $this->Translate($value === 'REDUCED' ? 'Reduced' : 'Maximum');
            $options[] = ['Value' => $value, 'Caption' => $caption, 'IconActive' => false, 'IconValue' => '', 'Color' => -1];
        }
        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION,
            'ICON' => 'bolt',
            'LAYOUT' => 0,
            'OPTIONS' => json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        ];
    }

    private function upgradeChargingCurrentPresentations(): void
    {
        $stored = $this->ReadAttributeString('ChargingCurrentPresentations');
        $managed = json_decode($stored, true);
        $managed = is_array($managed) ? $managed : [];
        foreach (['MaxChargeCurrentAC' => false, 'APIChargingSettingsMaxChargeCurrentAcAmpere' => true] as $ident => $ampere) {
            $id = @$this->GetIDForIdent($ident);
            if ($id === false || !IPS_VariableExists($id)) {
                unset($managed[$ident]);
                continue;
            }

            $variable = IPS_GetVariable($id);
            if ((int) ($variable['VariableType'] ?? -1) !== ($ampere ? VARIABLETYPE_INTEGER : VARIABLETYPE_STRING)
                || (string) ($variable['VariableCustomProfile'] ?? '') !== '') {
                unset($managed[$ident]);
                continue;
            }

            $system = (array) ($variable['VariablePresentation'] ?? []);
            $custom = (array) ($variable['VariableCustomPresentation'] ?? []);
            $read = $this->chargingCurrentReadPresentation($ampere);
            $selection = $this->chargingCurrentPresentation($ampere);
            // Older versions upgraded dynamically discovered ampere fields to
            // this exact custom default on top of a generic value presentation.
            $previousModuleUpgrade = $ampere && ($custom == $read || $custom == $selection)
                && ($system['PRESENTATION'] ?? null) === VARIABLE_PRESENTATION_VALUE_PRESENTATION
                && trim((string) ($system['ICON'] ?? '')) === ''
                && trim((string) ($system['SUFFIX'] ?? '')) === '';
            $ours = ($managed[$ident]['id'] ?? null) === $id
                && ($managed[$ident]['presentation'] ?? null) == $custom;
            if (($custom !== [] && !$ours && !$previousModuleUpgrade)
                || ($custom === [] && $system != $read && $system != $selection)) {
                // Stop following metadata as soon as the user overrides it.
                unset($managed[$ident]);
                continue;
            }

            $wanted = $this->chargingCurrentVariablePresentation($ampere);
            if (($custom !== [] ? $custom : $system) != $wanted) {
                IPS_SetVariableCustomPresentation($id, $wanted);
                $custom = $wanted;
            }
            if ($custom !== []) {
                $managed[$ident] = ['id' => $id, 'presentation' => $custom];
            } else {
                unset($managed[$ident]);
            }
        }
        $updated = json_encode((object) $managed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($updated !== $stored) {
            $this->WriteAttributeString('ChargingCurrentPresentations', $updated);
        }
    }

    private function updatePublicApiValuesFromRawData(): void
    {
        $raw = json_decode($this->ReadAttributeString('RawData'), true);
        if (!is_array($raw)) {
            return;
        }

        $vehicle = isset($raw['vehicle']) && is_array($raw['vehicle']) ? $raw['vehicle'] : [];
        if ($vehicle === []) {
            return;
        }

        $errors = isset($raw['errors']) && is_array($raw['errors']) ? $raw['errors'] : [];

        // A field may appear only in a later vehicle response. Discover before writing
        // so newly delivered values create their variables immediately.
        $this->ensurePublicApiVariables($vehicle);

        $this->setPublicApiString('VIN', $this->path($vehicle, 'vin', null));
        $this->setPublicApiString('TargetTemperatureUnit', $this->path($vehicle, 'airConditioning.targetTemperature.unit', null));
        $this->setPublicApiDateTimeString(
            'APIAirConditioningEstimatedReachOfTargetTemperatureAt',
            $this->path($vehicle, 'airConditioning.estimatedReachOfTargetTemperatureAt', null)
        );
        $this->setPublicApiBoolean('AirConditioningAtUnlock', $this->path($vehicle, 'airConditioning.airConditioningAtUnlock', null));
        $this->setPublicApiBoolean('WindowHeatingEnabled', $this->path($vehicle, 'airConditioning.windowHeating.enabled', null));
        $this->setPublicApiString('WindowHeatingFront', $this->path($vehicle, 'airConditioning.windowHeating.front', null), true);
        $this->setPublicApiString('WindowHeatingRear', $this->path($vehicle, 'airConditioning.windowHeating.rear', null), true);
        $this->setPublicApiBoolean('AtSavedChargingLocation', $this->path($vehicle, 'charging.isVehicleInSavedLocation', null));
        $this->setPublicApiString('AutoUnlockPlug', $this->path($vehicle, 'charging.settings.autoUnlockPlugWhenCharged', null), true);
        $this->setPublicApiInteger('BatteryCareTargetSOC', $this->path($vehicle, 'charging.settings.batteryCareModeTargetValueInPercent', null));
        $this->setPublicApiString('BatteryCareMode', $this->path($vehicle, 'charging.settings.chargingCareMode', null), true);
        $this->setPublicApiString('MaxChargeCurrentAC', $this->path($vehicle, 'charging.settings.maxChargeCurrentAc', null), true);
        $this->setPublicApiInteger('APIChargingSettingsMaxChargeCurrentAcAmpere', $this->path($vehicle, 'charging.settings.maxChargeCurrentAcAmpere', null));
        $availableModes = $this->path($vehicle, 'charging.settings.availableChargeModes', null);
        if (is_array($availableModes)) {
            $availableModes = implode(', ', array_map(static fn (mixed $mode): string => (string) $mode, $availableModes));
        }
        $this->setPublicApiString('APIChargingSettingsAvailableChargeModes', $availableModes, true);
        $chargeErrorReason = $this->path($vehicle, 'charging.status.chargingErrorReason', null);
        $chargingState = strtoupper((string) $this->path($vehicle, 'charging.status.state', ''));
        if ($chargingState === 'CHARGING_ERROR' && is_string($chargeErrorReason) && trim($chargeErrorReason) !== '') {
            $this->setPublicApiString('ChargingErrorReason', $chargeErrorReason, true);
        } elseif ($chargingState !== '' && $chargingState !== 'CHARGING_ERROR' && @$this->GetIDForIdent('ChargingErrorReason') !== false) {
            // No longer in an error state: clear the previously reported cause.
            $this->safeSetVehicleValue('ChargingErrorReason', '');
        }
        $this->setPublicApiString('PlugConnectionState', $this->path($vehicle, 'charging.status.plugConnectionState', null), true);
        $this->setPublicApiString('PlugLockState', $this->path($vehicle, 'charging.status.plugLockState', null), true);
        $this->setPublicApiInteger('RemainingChargingTime', $this->path($vehicle, 'charging.status.remainingTimeToFullyChargedInMinutes', null));
        $this->setPublicApiFloat('APIChargingStatusChargingRateInKilometersPerHour', $this->path($vehicle, 'charging.status.chargingRateInKilometersPerHour', null));

        $this->setPublicApiInteger('FuelLevelPercent', $this->path($vehicle, 'fuelStatus.primaryEngineRange.currentFuelLevelInPercent', null));
        $this->setPublicApiInteger('PrimaryEngineSOC', $this->path($vehicle, 'fuelStatus.primaryEngineRange.currentSoCInPercent', null));
        $this->setPublicApiInteger('FuelRange', $this->path($vehicle, 'fuelStatus.primaryEngineRange.remainingRangeInKm', null));
        $this->setPublicApiInteger('TotalRange', $this->path($vehicle, 'fuelStatus.totalRangeInKm', null));
        $this->setPublicApiString('APICarType', $this->path($vehicle, 'fuelStatus.carType', null), true);
        $this->setPublicApiString('APIPrimaryEngineType', $this->path($vehicle, 'fuelStatus.primaryEngineRange.engineType', null), true);
        $this->setPublicApiString('APISecondaryEngineType', $this->path($vehicle, 'fuelStatus.secondaryEngineRange.engineType', null), true);
        $this->setPublicApiString('APIAuxiliaryHeatingState', $this->path($vehicle, 'auxiliaryHeating.state', null), true);

        $duration = $this->path($vehicle, 'auxiliaryHeating.durationInSeconds', null);
        if ($duration !== null) {
            $this->setPublicApiInteger('AuxiliaryHeatingDuration', (int) round((float) $duration / 60));
        }

        $this->setPublicApiString('APIActiveVentilationState', $this->path($vehicle, 'activeVentilation.state', null), true);

        if (@$this->GetIDForIdent('APIAvailableChargeModes') !== false) {
            $this->setPublicApiInformation('APIAvailableChargeModes', $this->path($vehicle, 'charging.settings.availableChargeModes', null), $errors, 'CHARGING');
        }

        if (@$this->GetIDForIdent('APIRemoteOperations') !== false) {
            $operations = $this->path($vehicle, 'operations', $this->path($vehicle, 'remoteOperations', null));
            $this->setPublicApiInformation('APIRemoteOperations', $operations);
        }

        if (@$this->GetIDForIdent('APISupportedFeatures') !== false) {
            $this->setPublicApiInformation('APISupportedFeatures', $this->publicApiSupportedFeatures($vehicle, $errors));
        }

        $this->updateDynamicApiVariables($vehicle);
    }

    private function upgradeKnownDynamicApiVariable(array $entry): void
    {
        $definition = (array) ($entry['definition'] ?? []);
        $ident = (string) ($definition['ident'] ?? '');
        $path = (string) ($entry['path'] ?? '');
        if ($ident === '' || $path === '') {
            return;
        }

        $id = @$this->GetIDForIdent($ident);
        if ($id === false || !IPS_VariableExists($id)) {
            return;
        }

        $variable = IPS_GetVariable($id);
        $customPresentation = (array) ($variable['VariableCustomPresentation'] ?? []);
        if ($customPresentation === []) {
            $systemPresentation = (array) ($variable['VariablePresentation'] ?? []);
            $genericPresentation = ($systemPresentation['PRESENTATION'] ?? null) === VARIABLE_PRESENTATION_VALUE_PRESENTATION
                && trim((string) ($systemPresentation['ICON'] ?? '')) === ''
                && trim((string) ($systemPresentation['SUFFIX'] ?? '')) === '';

            if ($genericPresentation) {
                IPS_SetVariableCustomPresentation($id, (array) $definition['presentation']);
            }
        }

        $object = IPS_GetObject($id);
        $currentName = (string) ($object['ObjectName'] ?? '');
        $genericName = 'API ' . implode(' / ', array_map([$this, 'humanizeApiPathPart'], explode('.', $path)));
        if ($currentName === $ident || $currentName === $genericName) {
            IPS_SetName($id, $this->Translate((string) $definition['name']));
        }
    }

    private function ensureDynamicApiVariables(array $vehicle): void
    {
        $known = [];
        foreach ($this->knownVehicleDataPaths() as $path) {
            $known[$path] = true;
        }
        foreach ($this->publicApiVariableDefinitions() as $entry) {
            $known[(string) $entry['path']] = true;
        }
        foreach (['renderUrl', 'operations', 'remoteOperations'] as $path) {
            $known[$path] = true;
        }

        foreach ($this->flattenDynamicApiScalars($vehicle, $this->ReadPropertyBoolean('ShowChargingLocations')) as $path => $value) {
            if (isset($known[$path]) || str_ends_with($path, '.carCapturedTimestamp')) {
                continue;
            }
            try {
                $definition = $this->dynamicApiVariableDefinition($path, $value);
                if ($definition !== null) {
                    $this->registerVariableOnce($definition);
                }
            } catch (Throwable $error) {
                $this->LogMessage(sprintf('MySkoda: API field %s: %s', $path, $error->getMessage()), KL_WARNING);
            }
        }
    }

    private function updateDynamicApiVariables(array $vehicle): void
    {
        $known = [];
        foreach ($this->knownVehicleDataPaths() as $path) {
            $known[$path] = true;
        }
        foreach ($this->publicApiVariableDefinitions() as $entry) {
            $known[(string) $entry['path']] = true;
        }
        foreach (['renderUrl', 'operations', 'remoteOperations'] as $path) {
            $known[$path] = true;
        }

        foreach ($this->flattenDynamicApiScalars($vehicle, true) as $path => $value) {
            if (isset($known[$path]) || str_ends_with($path, '.carCapturedTimestamp')) {
                continue;
            }
            $ident = $this->dynamicApiIdent($path);
            {
                $id = @$this->GetIDForIdent($ident);
                if ($id === false || !IPS_VariableExists($id)) {
                    continue;
                }
                try {
                    $type = (int) IPS_GetVariable($id)['VariableType'];
                    $typedValue = match ($type) {
                        VARIABLETYPE_BOOLEAN => is_bool($value) ? $value : null,
                        VARIABLETYPE_INTEGER => is_int($value) ? $value : null,
                        VARIABLETYPE_FLOAT => is_numeric($value) ? (float) $value : null,
                        VARIABLETYPE_STRING => is_scalar($value) ? (string) $value : null,
                        default => null
                    };
                    if ($typedValue === null) {
                        $this->SendDebug('API type mismatch', $ident . ': ' . get_debug_type($value), 0);
                        continue;
                    }
                    $this->SetValue($ident, $typedValue);
                } catch (Throwable $error) {
                    $this->LogMessage(sprintf('MySkoda: API value %s: %s', $ident, $error->getMessage()), KL_WARNING);
                }
            }
        }
    }

    private function flattenDynamicApiScalars(array $vehicle, bool $includeChargingProfiles): array
    {
        $flat = $this->flattenVehicleScalars($vehicle);
        // Creation is opt-in, but existing charging-location variables keep updating.
        if ($includeChargingProfiles) {
            $flat += $this->flattenChargingProfileScalars($vehicle);
        }
        return $flat;
    }

    private function flattenChargingProfileScalars(array $vehicle): array
    {
        $profiles = $this->path($vehicle, 'chargingProfiles.profiles', null);
        if (!is_array($profiles)) {
            return [];
        }
        $flat = [];
        foreach ($profiles as $profile) {
            if (!is_array($profile) || !$this->validChargingProfileId($profile['id'] ?? null)) {
                continue;
            }
            $id = (int) $profile['id'];
            $prefix = 'chargingProfiles.profiles.' . $id;
            $fields = ['id' => $id];
            foreach (['name', 'settings'] as $key) {
                if (array_key_exists($key, $profile)) {
                    $fields[$key] = $profile[$key];
                }
            }
            $flat += $this->flattenVehicleScalars($fields, $prefix);
            foreach (['preferredChargingTimes', 'timers'] as $section) {
                if (!is_array($profile[$section] ?? null)) {
                    continue;
                }
                foreach ($profile[$section] as $entry) {
                    if (!is_array($entry) || !$this->validChargingProfileId($entry['id'] ?? null)) {
                        continue;
                    }
                    // API IDs are stable even if array order changes.
                    $flat += $this->flattenVehicleScalars(
                        $entry,
                        $prefix . '.' . $section . '.' . (int) $entry['id']
                    );
                }
            }
        }
        return $flat;
    }

    private function validChargingProfileId(mixed $id): bool
    {
        return (is_int($id) || (is_string($id) && ctype_digit($id))) && (int) $id >= 0;
    }

    private function flattenVehicleScalars(array $data, string $prefix = ''): array
    {
        $flat = [];
        foreach ($data as $key => $value) {
            $key = (string) $key;
            $path = $prefix === '' ? $key : $prefix . '.' . $key;

            if (is_array($value)) {
                if ($value === []) {
                    continue;
                }
                if (array_is_list($value)) {
                    $allScalar = true;
                    foreach ($value as $item) {
                        if (!is_scalar($item)) {
                            $allScalar = false;
                            break;
                        }
                    }
                    if ($allScalar) {
                        $flat[$path] = implode(', ', array_map(static fn (mixed $v): string => (string) $v, $value));
                    }
                    continue;
                }
                $flat += $this->flattenVehicleScalars($value, $path);
                continue;
            }

            if ($value !== null && is_scalar($value)) {
                $flat[$path] = $value;
            }
        }
        return $flat;
    }

    private function dynamicApiVariableDefinition(string $path, mixed $value): ?array
    {
        if (str_starts_with($path, 'chargingProfiles.profiles.')) {
            return $this->chargingProfileVariableDefinition($path, $value);
        }
        $ident = $this->dynamicApiIdent($path);
        $name = 'API ' . implode(' / ', array_map([$this, 'humanizeApiPathPart'], explode('.', $path)));
        $position = 2000 + (abs((int) crc32($path)) % 100000);

        if (is_bool($value)) {
            return $this->variable($ident, $name, VARIABLETYPE_BOOLEAN, $position, $this->booleanYesNoPresentation(true));
        }
        if (is_int($value)) {
            return $this->variable($ident, $name, VARIABLETYPE_INTEGER, $position, $this->valuePresentation());
        }
        if (is_float($value)) {
            return $this->variable($ident, $name, VARIABLETYPE_FLOAT, $position, $this->valuePresentation('', '', 2));
        }
        if (is_string($value)) {
            return $this->variable($ident, $name, VARIABLETYPE_STRING, $position, $this->valuePresentation());
        }
        return null;
    }

    private function chargingProfileVariableDefinition(string $path, mixed $value): ?array
    {
        if (preg_match('/^chargingProfiles\.profiles\.([0-9]+)\.(.+)$/', $path, $match) !== 1) {
            return null;
        }

        $ident = $this->dynamicApiIdent($path);
        $field = $match[2];
        $position = 2000 + min(9999, (int) $match[1]) * 1000;
        // Keep the saved location ID concise and first for mobile displays.
        // The descriptive field follows it: LO1 = saved location with API ID 1.
        $locationPrefix = 'LO' . $match[1] . ' · ';
        $icon = 'sliders-horizontal';
        $percent = false;
        $labels = [
            'id' => 'Profile ID',
            'name' => 'Name',
            'settings.autoUnlockPlugWhenCharged' => 'Unlock plug',
            'settings.maxChargingCurrent' => 'AC current',
            'settings.minBatteryStateOfCharge.minimumBatteryStateOfChargeInPercent' => 'Min. SOC',
            'settings.targetStateOfChargeInPercent' => 'Target SOC'
        ];
        $positions = [
            'id' => 0,
            'name' => 10,
            'settings.autoUnlockPlugWhenCharged' => 20,
            'settings.maxChargingCurrent' => 30,
            'settings.minBatteryStateOfCharge.minimumBatteryStateOfChargeInPercent' => 40,
            'settings.targetStateOfChargeInPercent' => 50
        ];
        $icons = [
            'id' => 'hash',
            'name' => 'house',
            'settings.autoUnlockPlugWhenCharged' => 'plug',
            'settings.maxChargingCurrent' => 'bolt',
            'settings.minBatteryStateOfCharge.minimumBatteryStateOfChargeInPercent' => 'battery-half',
            'settings.targetStateOfChargeInPercent' => 'battery-full'
        ];

        if (preg_match('/^(preferredChargingTimes|timers)\.([0-9]+)\.(.+)$/', $field, $child) === 1) {
            $group = $child[1];
            $field = $child[3];
            $childLabels = [
                'id' => 'ID',
                'enabled' => 'Active',
                'startTime' => 'Start',
                'endTime' => 'End',
                'type' => 'Type',
                'recurringOn' => 'Days',
                'time' => 'Time'
            ];
            $childPositions = [
                'id' => 0, 'enabled' => 1, 'startTime' => 2,
                'endTime' => 3, 'type' => 2, 'recurringOn' => 3, 'time' => 4
            ];
            $childIcons = [
                'id' => 'hash',
                'enabled' => $group === 'timers' ? 'calendar-check' : 'clock',
                'startTime' => 'clock',
                'endTime' => 'clock',
                'type' => 'repeat',
                'recurringOn' => 'calendar-days',
                'time' => 'clock'
            ];
            $fieldParts = explode('.', $field);
            $fallbackLabel = $this->humanizeApiPathPart((string) end($fieldParts));
            $shortLabel = isset($childLabels[$field])
                ? $this->Translate($childLabels[$field])
                : $fallbackLabel;
            // "Zeit" = preferred charging time, "Timer" = timer, LO = saved location.
            $title = $locationPrefix . $shortLabel . ' '
                . ($group === 'timers' ? 'Timer' : 'Zeit') . $child[2];
            $position += ($group === 'timers' ? 500 : 200) + min(29, (int) $child[2]) * 10 + ($childPositions[$field] ?? 9);
            $icon = $childIcons[$field] ?? 'calendar-days';
        } else {
            $fieldParts = explode('.', $field);
            $fallbackLabel = $this->humanizeApiPathPart((string) end($fieldParts));
            $shortLabel = isset($labels[$field])
                ? $this->Translate($labels[$field])
                : $fallbackLabel;
            $title = $locationPrefix . $shortLabel;
            $position += $positions[$field] ?? (60 + (abs((int) crc32($field)) % 100));
            $icon = $icons[$field] ?? 'sliders-horizontal';
            $percent = in_array($field, [
                'settings.minBatteryStateOfCharge.minimumBatteryStateOfChargeInPercent',
                'settings.targetStateOfChargeInPercent'
            ], true);
        }

        if (is_bool($value)) {
            return $this->variable($ident, $title, VARIABLETYPE_BOOLEAN, $position,
                $this->booleanYesNoPresentation(true, $icon));
        }
        if (is_int($value)) {
            return $this->variable($ident, $title, VARIABLETYPE_INTEGER, $position,
                $this->valuePresentation($icon, $percent ? ' %' : '', 0));
        }
        if (is_float($value)) {
            return $this->variable($ident, $title, VARIABLETYPE_FLOAT, $position,
                $this->valuePresentation($icon, $percent ? ' %' : '', 2));
        }
        if (!is_string($value)) {
            return null;
        }
        if ($field === 'settings.autoUnlockPlugWhenCharged') {
            return $this->variable($ident, $title, VARIABLETYPE_STRING, $position,
                $this->publicApiEnumPresentation('plug', [
                    ['OFF', 'Off', 'lock', -1],
                    ['ON', 'On', 'lock-open', 0x22C55E],
                    ['PERMANENT', 'Permanent', 'lock-open', 0x22C55E],
                    ['UNKNOWN', 'Unknown', 'circle-question', -1]
                ]));
        }
        if ($field === 'settings.maxChargingCurrent') {
            return $this->variable($ident, $title, VARIABLETYPE_STRING, $position,
                $this->publicApiEnumPresentation('bolt', [
                    ['MAXIMUM', 'Maximum', 'bolt', -1],
                    ['REDUCED', 'Reduced', 'gauge', -1],
                    ['UNKNOWN', 'Unknown', 'circle-question', -1]
                ]));
        }
        if ($field === 'type') {
            return $this->variable($ident, $title, VARIABLETYPE_STRING, $position,
                $this->publicApiEnumPresentation('repeat', [
                    ['RECURRING', 'Recurring', 'repeat', -1],
                    ['ONE_TIME', 'One time', 'calendar-days', -1],
                    ['UNKNOWN', 'Unknown', 'circle-question', -1]
                ]));
        }
        return $this->variable($ident, $title, VARIABLETYPE_STRING, $position,
            $this->valuePresentation($icon));
    }

    private function dynamicApiIdent(string $path): string
    {
        if (preg_match('/^chargingProfiles\.profiles\.([0-9]+)\.(.+)$/', $path, $match) === 1) {
            $known = [
                'id' => 'ID',
                'name' => 'Name',
                'settings.autoUnlockPlugWhenCharged' => 'AutoUnlockPlug',
                'settings.maxChargingCurrent' => 'MaxChargingCurrent',
                'settings.minBatteryStateOfCharge.minimumBatteryStateOfChargeInPercent' => 'MinimumSOC',
                'settings.targetStateOfChargeInPercent' => 'TargetSOC'
            ];
            $ident = 'ChargingProfile' . $match[1];
            $suffix = $match[2];
            if (isset($known[$suffix])) {
                $ident .= $known[$suffix];
            } elseif (preg_match('/^(preferredChargingTimes|timers)\.([0-9]+)\.(.+)$/', $suffix, $child) === 1) {
                $ident .= ($child[1] === 'timers' ? 'Timer' : 'PreferredTime') . $child[2];
                $parts = preg_split('/[^A-Za-z0-9]+/', $child[3]) ?: [];
                foreach ($parts as $part) {
                    $ident .= $part === 'id' ? 'ID' : ucfirst($part);
                }
            } else {
                $parts = preg_split('/[^A-Za-z0-9]+/', $suffix) ?: [];
                foreach ($parts as $part) {
                    $ident .= ucfirst($part);
                }
            }
            return strlen($ident) > 60
                ? substr($ident, 0, 51) . strtoupper(substr(sha1($path), 0, 8))
                : $ident;
        }

        $parts = preg_split('/[^A-Za-z0-9]+/', $path) ?: [];
        $ident = 'API';
        foreach ($parts as $part) {
            if ($part !== '') {
                $ident .= ucfirst($part);
            }
        }
        if (strlen($ident) > 60) {
            $ident = substr($ident, 0, 51) . strtoupper(substr(sha1($path), 0, 8));
        }
        return $ident;
    }

    private function humanizeApiPathPart(string $part): string
    {
        $text = preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $part);
        return ucfirst((string) $text);
    }

    private function engineTypePresentation(): array
    {
        return $this->publicApiEnumPresentation('gas-pump', [
            ['GASOLINE', 'Gasoline', 'gas-pump', -1],
            ['DIESEL', 'Diesel', 'gas-pump', -1],
            ['ELECTRIC', 'Electric', 'bolt', -1],
            ['BEV', 'Electric', 'bolt', -1],
            ['HYBRID', 'Hybrid', 'leaf', -1],
            ['PHEV', 'Plug-in hybrid', 'plug', -1],
            ['UNKNOWN', 'Unknown', 'circle-question', 0x6B7280]
        ]);
    }

    private function setPublicApiInformation(
        string $ident,
        mixed $value,
        array $errors = [],
        string $errorPrefix = '',
        bool $uppercase = false
    ): void {
        if (@$this->GetIDForIdent($ident) === false) {
            return;
        }

        $text = $this->publicApiValueAsString($value);
        if ($text !== '') {
            $this->SetValue($ident, $uppercase ? strtoupper($text) : $text);
            return;
        }

        $reason = $value === []
            ? $this->Translate('No entries')
            : $this->Translate('Not provided');

        if ($errorPrefix !== '') {
            $types = [];
            foreach ($errors as $error) {
                if (is_array($error) && is_string($error['type'] ?? null)) {
                    $types[strtoupper(trim($error['type']))] = true;
                }
            }

            if (isset($types[$errorPrefix . '_UNSUPPORTED'])) {
                $reason = $this->Translate('Unsupported');
            } elseif (isset($types[$errorPrefix . '_DISABLED'])) {
                $reason = $this->Translate('Service disabled');
            } elseif (isset($types[$errorPrefix . '_UNAVAILABLE'])) {
                $reason = $this->Translate('Temporarily unavailable');
            }
        }

        $this->SetValue($ident, $reason);
    }

    private function setPublicApiString(string $ident, mixed $value, bool $uppercase = false): void
    {
        if ($value === null || @$this->GetIDForIdent($ident) === false) {
            return;
        }
        $text = trim((string) $value);
        $this->SetValue($ident, $uppercase ? strtoupper($text) : $text);
    }

    private function setPublicApiDateTimeString(string $ident, mixed $value): void
    {
        if ($value === null || @$this->GetIDForIdent($ident) === false) {
            return;
        }

        $timestamp = $this->toTimestamp($value);
        $text = $timestamp > 0 ? date('d.m.Y H:i:s', $timestamp) : trim((string) $value);
        $this->SetValue($ident, $text);
    }

    private function setPublicApiInteger(string $ident, mixed $value): void
    {
        if ($value === null || @$this->GetIDForIdent($ident) === false) {
            return;
        }
        $this->SetValue($ident, (int) $value);
    }

    private function setPublicApiFloat(string $ident, mixed $value): void
    {
        if ($value === null) {
            return;
        }
        $id = @$this->GetIDForIdent($ident);
        if ($id === false || !IPS_VariableExists($id)) {
            return;
        }

        $variable = IPS_GetVariable($id);
        if ((int) ($variable['VariableType'] ?? -1) === VARIABLETYPE_INTEGER) {
            // Compatibility with 1.8 test builds that created this dynamic field
            // as Integer when the API first returned an integral value such as 0.
            $this->SetValue($ident, (int) round((float) $value));
            return;
        }

        $this->SetValue($ident, (float) $value);
    }

    private function setPublicApiBoolean(string $ident, mixed $value): void
    {
        if ($value === null || @$this->GetIDForIdent($ident) === false) {
            return;
        }
        $this->SetValue($ident, (bool) $value);
    }

    private function publicApiValueAsString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_string($value) || is_int($value) || is_float($value)) {
            return trim((string) $value);
        }
        if (!is_array($value) || $value === []) {
            return '';
        }
        if (array_is_list($value)) {
            $items = [];
            foreach ($value as $item) {
                if (!is_scalar($item)) {
                    $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    return is_string($json) ? $json : '';
                }
                $items[] = (string) $item;
            }
            return implode(', ', $items);
        }

        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($json) ? $json : '';
    }

    private function publicApiSupportedFeatures(array $vehicle, array $errors): string
    {
        $parts = ['status', 'fuelStatus', 'odometer', 'parkingPosition', 'airConditioning', 'auxiliaryHeating', 'activeVentilation', 'charging', 'chargingProfiles'];
        $supported = [];
        foreach ($parts as $part) {
            if (array_key_exists($part, $vehicle)) {
                $supported[] = $part;
            }
        }
        return implode(', ', $supported);
    }

    private function publicApiEnumPresentation(string $icon, array $states): array
    {
        $options = [];
        foreach ($states as [$value, $caption, $optionIcon, $color]) {
            $options[] = [
                'Value' => $value,
                'Caption' => $this->Translate($caption),
                'IconActive' => $optionIcon !== '',
                'IconValue' => $optionIcon,
                'ColorActive' => $color >= 0,
                'ColorValue' => $color
            ];
        }

        return [
            'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'ICON' => $icon,
            'COLOR' => -1,
            'OPTIONS' => json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        ];
    }
}
