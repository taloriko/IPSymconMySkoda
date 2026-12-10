<?php

declare(strict_types=1);

trait MySkodaNotificationTrait
{
    private const KEY_WARNING_SECONDS = 30 * 86400;
    private const DISABLED_VEHICLE_SERVICES = [
        'VEHICLE_STATUS_DISABLED' => 'Vehicle status (doors, windows and locking)',
        'ODOMETER_DISABLED' => 'Odometer reading',
        'PARKING_POSITION_DISABLED' => 'Parking position and address'
    ];

    public function TestNotification(): bool
    {
        if (!$this->validateNotificationTarget(true)) {
            return false;
        }

        return $this->sendSymconNotification(
            $this->ReadPropertyInteger('NotificationInstanceID'),
            $this->Translate('MySkoda test notification'),
            $this->Translate('Notifications from the MySkoda module are configured correctly.')
        );
    }

    private function updateKeyExpiryWarning(): void
    {
        $expiry = $this->ReadAttributeInteger('ApiKeyExpiresAt');
        $warning = $expiry > 0 && ($expiry - time()) <= self::KEY_WARNING_SECONDS;

        if (@$this->GetIDForIdent('ApiKeyWarning') !== false) {
            $this->SetValue('ApiKeyWarning', $warning);
        }

        if (!$warning) {
            if ($expiry > time() + self::KEY_WARNING_SECONDS) {
                $this->WriteAttributeInteger('KeyExpiryNotifiedFor', 0);
                $this->WriteAttributeInteger('KeyExpiryNotificationLastAttempt', 0);
            }
            return;
        }

        if (!$this->ReadPropertyBoolean('NotifyKeyExpiry') || !$this->validateNotificationTarget(false)) {
            return;
        }
        if ($this->ReadAttributeInteger('KeyExpiryNotifiedFor') === $expiry) {
            return;
        }

        $lastAttempt = $this->ReadAttributeInteger('KeyExpiryNotificationLastAttempt');
        if ($lastAttempt > 0 && (time() - $lastAttempt) < 86400) {
            return;
        }

        $this->WriteAttributeInteger('KeyExpiryNotificationLastAttempt', time());
        $days = max(0, (int) ceil(($expiry - time()) / 86400));
        $text = sprintf($this->Translate('The MySkoda API key expires in %d days. Please create a new key in the MySkoda app.'), $days);

        if ($this->sendSymconNotification(
            $this->ReadPropertyInteger('NotificationInstanceID'),
            $this->Translate('MySkoda API key warning'),
            $text
        )) {
            $this->WriteAttributeInteger('KeyExpiryNotifiedFor', $expiry);
        }
    }

    /**
     * The Public API can return a valid vehicle response with partial errors.
     * These codes mean Škoda has disabled the corresponding services, not
     * that the local API key itself has expired.
     */
    private function disabledVehicleServiceCodes(array $envelope): array
    {
        $errors = $envelope['errors'] ?? [];
        if (!is_array($errors)) {
            return [];
        }

        $received = [];
        foreach ($errors as $error) {
            if (!is_array($error) || !is_string($error['type'] ?? null)) {
                continue;
            }
            $type = strtoupper(trim($error['type']));
            if (array_key_exists($type, self::DISABLED_VEHICLE_SERVICES)) {
                $received[$type] = true;
            }
        }

        // Stable order is important for one-time notification deduplication.
        return array_values(array_filter(
            array_keys(self::DISABLED_VEHICLE_SERVICES),
            static fn (string $code): bool => isset($received[$code])
        ));
    }

    private function disabledVehicleServiceNoticeText(array $codes): string
    {
        $names = [];
        foreach ($codes as $code) {
            if (isset(self::DISABLED_VEHICLE_SERVICES[$code])) {
                $names[] = $this->Translate(self::DISABLED_VEHICLE_SERVICES[$code]);
            }
        }
        return sprintf(
            $this->Translate('Skoda has disabled these vehicle services: %s. The affected information is not being updated; the affected variables are greyed out and keep their last value. A possible reason is an expired Car Connect remote access service.'),
            implode(', ', $names)
        );
    }

    /**
     * The Push service has tighter length limits than the configuration UI.
     * Keep all the relevant warning detail in the instance configuration,
     * but send a short actionable mobile message.
     */
    private function disabledVehicleServicePushText(array $codes): string
    {
        $shortNames = [
            'VEHICLE_STATUS_DISABLED' => $this->Translate('Vehicle status data'),
            'ODOMETER_DISABLED' => $this->Translate('Odometer data'),
            'PARKING_POSITION_DISABLED' => $this->Translate('Parking position data')
        ];
        $affected = [];
        foreach ($codes as $code) {
            if (isset($shortNames[$code])) {
                $affected[] = $shortNames[$code];
            }
        }
        return sprintf(
            $this->Translate('Skoda disabled: %s. These values are not updated. Possible cause: expired Car Connect remote access.'),
            implode(', ', $affected)
        );
    }

    /**
     * Use only the last successfully fetched response for the configured VIN.
     * A VIN change must not show the previous vehicle's warning.
     */
    private function disabledVehicleServiceWarningCaption(): string
    {
        $raw = $this->storedVehicleEnvelope();
        if (!is_array($raw['vehicle'] ?? null)) {
            return '';
        }

        $configuredVin = $this->configuredVin();
        $receivedVin = strtoupper(trim((string) ($raw['vehicle']['vin'] ?? '')));
        if ($configuredVin === '' || $receivedVin !== $configuredVin) {
            return '';
        }

        $codes = $this->disabledVehicleServiceCodes($raw);
        if ($codes === []) {
            $pending = $this->pendingDisabledVehicleServiceCodes();
            if ($pending !== [] && !$this->disabledVehicleServicesRecovered($raw['vehicle'], $pending)) {
                $codes = $pending;
            }
        }
        return $codes === [] ? '' : '⚠️ ' . $this->disabledVehicleServiceNoticeText($codes);
    }

    /**
     * One Info notification per outage. The boolean flag is only set when
     * Symcon accepts the notification, never when errors are merely observed.
     * It is cleared only after the previously unavailable values actually
     * reappear in a successful vehicle response.
     */
    private function updateDisabledVehicleServices(array $envelope): void
    {
        $codes = $this->disabledVehicleServiceCodes($envelope);
        $this->WriteAttributeString('DisabledServicesAlertStatus', $this->Translate('No disabled services detected.'));
        $pendingCodes = $this->pendingDisabledVehicleServiceCodes();

        if ($codes !== []) {
            // Remember all affected services across partial recoveries.
            $pendingCodes = array_values(array_unique(array_merge($pendingCodes, $codes)));
            $this->WriteAttributeString('DisabledServicesPendingRecovery', implode('|', $pendingCodes));
            $this->markDisabledVehicleServiceVariables($codes);

            // Service alerts have their own opt-in independently of API-key
            // expiry warnings. Leaving this disabled must not set the
            // sent flag or discard the current outage information.
            if (!$this->ReadPropertyBoolean('NotifyDisabledVehicleServices')) {
                $this->WriteAttributeString('DisabledServicesAlertStatus', $this->Translate('Info notification disabled in instance settings.'));
                return;
            }

            if ($this->ReadAttributeBoolean('DisabledServicesNotificationSent')) {
                $this->WriteAttributeString('DisabledServicesAlertStatus', $this->Translate('Info notification already sent for this outage.'));
                return;
            }

            if (!$this->validateNotificationTarget(false)) {
                $this->WriteAttributeString('DisabledServicesAlertStatus', $this->Translate('No valid visualization selected for Info notifications.'));
                $this->SendDebug('Disabled service notification', 'No valid visualization configured.', 0);
                return;
            }

            // Only real failed attempts are throttled. Older 1.9.3/1.9.4
            // signature/attempt attributes cannot suppress a first send.
            $lastAttempt = $this->ReadAttributeInteger('DisabledServicesNotificationLastAttempt');
            if ($lastAttempt > 0 && time() - $lastAttempt < 3600) {
                $this->WriteAttributeString('DisabledServicesAlertStatus', $this->Translate('Previous notification attempt failed; retry after one hour.'));
                return;
            }

            $this->WriteAttributeInteger('DisabledServicesNotificationLastAttempt', time());
            $sent = $this->sendSymconNotification(
                $this->ReadPropertyInteger('NotificationInstanceID'),
                $this->Translate('MySkoda: Services disabled'),
                $this->disabledVehicleServicePushText($codes)
            );
            if (!$sent) {
                $this->WriteAttributeString('DisabledServicesAlertStatus', $this->Translate('Info notification could not be sent.'));
                $this->SendDebug('Disabled service notification', 'Sending failed; retry is possible after one hour.', 0);
                return;
            }

            $this->WriteAttributeString('DisabledServicesAlertStatus', $this->Translate('Info notification accepted by Symcon.'));
            $this->WriteAttributeBoolean('DisabledServicesNotificationSent', true);
            $this->WriteAttributeInteger('DisabledServicesNotificationSentAt', time());
            $this->SendDebug('Disabled service notification', 'Info accepted by the configured Symcon visualization.', 0);
            return;
        }

        if ($pendingCodes === [] || !is_array($envelope['vehicle'] ?? null)) {
            $this->markDisabledVehicleServiceVariables([]);
            return;
        }

        if (!$this->disabledVehicleServicesRecovered($envelope['vehicle'], $pendingCodes)) {
            $this->WriteAttributeString('DisabledServicesAlertStatus', $this->Translate('No error codes, but affected data have not recovered.'));
            $this->markDisabledVehicleServiceVariables($pendingCodes);
            return;
        }

        $this->markDisabledVehicleServiceVariables([]);

        $this->WriteAttributeBoolean('DisabledServicesNotificationSent', false);
        $this->WriteAttributeString('DisabledServicesPendingRecovery', '');
        $this->WriteAttributeInteger('DisabledServicesNotificationLastAttempt', 0);
        $this->WriteAttributeInteger('DisabledServicesNotificationSentAt', 0);
        $this->SendDebug('Disabled service notification', 'Services recovered; notification flag reset.', 0);
    }

    /**
     * Variables whose values Skoda no longer delivers while a service is
     * disabled. Fixed variables come from their source paths; automatically
     * created API values are matched by the ident prefix of their path.
     */
    private function disabledVehicleServiceIdents(array $codes): array
    {
        $prefixes = [
            'VEHICLE_STATUS_DISABLED' => ['status.', 'APIStatus'],
            'ODOMETER_DISABLED' => ['odometer.', 'APIOdometer'],
            'PARKING_POSITION_DISABLED' => ['parkingPosition.', 'APIParkingPosition']
        ];
        $pathPrefixes = [];
        $identPrefixes = [];
        foreach ($codes as $code) {
            if (isset($prefixes[$code])) {
                $pathPrefixes[] = $prefixes[$code][0];
                $identPrefixes[] = $prefixes[$code][1];
            }
        }
        if ($pathPrefixes === []) {
            return [];
        }

        $idents = [];
        foreach ($this->vehicleVariableSourcePaths() as $ident => $paths) {
            foreach ($paths as $path) {
                foreach ($pathPrefixes as $prefix) {
                    if (str_starts_with($path, $prefix)) {
                        $idents[$ident] = true;
                    }
                }
            }
        }
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $childId) {
            $ident = (string) (IPS_GetObject($childId)['ObjectIdent'] ?? '');
            foreach ($identPrefixes as $prefix) {
                if ($ident !== '' && str_starts_with($ident, $prefix)) {
                    $idents[$ident] = true;
                }
            }
        }
        return array_keys($idents);
    }

    /**
     * Grey out (Symcon "disabled") the variables of disabled services so stale
     * values are recognizable in console and visualization. Only variables the
     * module disabled itself are remembered and re-enabled on recovery; a
     * variable the user disabled is never touched.
     */
    private function markDisabledVehicleServiceVariables(array $codes): void
    {
        $marked = json_decode($this->ReadAttributeString('DisabledServicesMarkedIdents'), true);
        $marked = is_array($marked) ? array_fill_keys(array_map('strval', $marked), true) : [];
        $affected = array_fill_keys($this->disabledVehicleServiceIdents($codes), true);

        foreach (array_keys($marked) as $ident) {
            if (isset($affected[$ident])) {
                continue;
            }
            $id = @$this->GetIDForIdent($ident);
            if ($id !== false && IPS_VariableExists($id) && (IPS_GetObject($id)['ObjectIsDisabled'] ?? false)) {
                IPS_SetDisabled($id, false);
            }
            unset($marked[$ident]);
        }

        foreach (array_keys($affected) as $ident) {
            $id = @$this->GetIDForIdent($ident);
            if ($id === false || !IPS_VariableExists($id)) {
                continue;
            }
            // Already marked: respect a manual re-enable during the outage.
            if (!isset($marked[$ident]) && !(IPS_GetObject($id)['ObjectIsDisabled'] ?? false)) {
                IPS_SetDisabled($id, true);
                $marked[$ident] = true;
            }
        }

        $this->WriteAttributeString('DisabledServicesMarkedIdents', json_encode(array_keys($marked)));
    }

    private function disabledServicesAlertFeedbackCaption(): string
    {
        $status = trim($this->ReadAttributeString('DisabledServicesAlertStatus'));
        if ($status === '') {
            $status = $this->Translate('No notification check performed yet.');
        }
        return 'ℹ️ ' . $status;
    }

    private function pendingDisabledVehicleServiceCodes(): array
    {
        $stored = explode('|', $this->ReadAttributeString('DisabledServicesPendingRecovery'));
        return array_values(array_filter(
            array_keys(self::DISABLED_VEHICLE_SERVICES),
            static fn (string $code): bool => in_array($code, $stored, true)
        ));
    }

    private function disabledVehicleServicesRecovered(array $vehicle, array $codes): bool
    {
        foreach ($codes as $code) {
            $restored = match ($code) {
                'VEHICLE_STATUS_DISABLED' => is_array($vehicle['status'] ?? null)
                    && $vehicle['status'] !== [],
                'ODOMETER_DISABLED' => is_numeric($this->path($vehicle, 'odometer.mileageInKm')),
                'PARKING_POSITION_DISABLED' => is_array($vehicle['parkingPosition'] ?? null)
                    && $vehicle['parkingPosition'] !== [],
                default => false
            };

            if (!$restored) {
                return false;
            }
        }
        return true;
    }

    /**
     * Recheck the last valid response after module/configuration updates.
     * The API may already have reported disabled services before this
     * feature or notification target was configured. Never send a warning
     * for cached data belonging to a different configured vehicle.
     */
    private function updateDisabledVehicleServicesFromStoredData(): void
    {
        $raw = $this->storedVehicleEnvelope();
        if (!is_array($raw['vehicle'] ?? null)) {
            return;
        }

        $configuredVin = $this->configuredVin();
        $responseVin = strtoupper(trim((string) ($raw['vehicle']['vin'] ?? '')));
        if ($configuredVin === '' || $responseVin !== $configuredVin) {
            return;
        }

        $this->updateDisabledVehicleServices($raw);
    }

    private function getVisualizationModuleIds(): array
    {
        if (!function_exists('IPS_GetInstanceListByModuleType')) {
            return [];
        }

        $moduleIds = [];
        foreach ((array) @IPS_GetInstanceListByModuleType(6) as $instanceId) {
            $instance = @IPS_GetInstance((int) $instanceId);
            $moduleId = (string) ($instance['ModuleInfo']['ModuleID'] ?? '');
            if ($moduleId !== '') {
                $moduleIds[$moduleId] = true;
            }
        }
        return array_keys($moduleIds);
    }

    private function validateNotificationTarget(bool $updateForm): bool
    {
        $info = $this->notificationTargetInfo($this->ReadPropertyInteger('NotificationInstanceID'));
        if ($updateForm) {
            try {
                $this->UpdateFormField('NotificationTargetFeedback', 'caption', $this->notificationTargetCaption($info));
            } catch (Throwable) {
            }
        }
        return (bool) ($info['valid'] ?? false);
    }

    private function notificationTargetFeedbackCaption(): string
    {
        return $this->notificationTargetCaption($this->notificationTargetInfo($this->ReadPropertyInteger('NotificationInstanceID')));
    }

    private function notificationTargetCaption(array $info): string
    {
        if (($info['valid'] ?? false) === true) {
            return '✅ ' . sprintf(
                $this->Translate('Notification target: %s (%s)'),
                (string) ($info['name'] ?? ''),
                (string) ($info['moduleName'] ?? $this->Translate('Visualization'))
            );
        }

        $reason = trim((string) ($info['reason'] ?? ''));
        if ($reason === '') {
            $reason = $this->Translate('Select a Tile Visualization or WebFront for notifications.');
        }
        return 'ℹ️ ' . $reason;
    }

    private function notificationTargetInfo(int $instanceId): array
    {
        if ($instanceId <= 0) {
            return ['valid' => false, 'reason' => $this->Translate('Select a Tile Visualization or WebFront for notifications.')];
        }
        if (!function_exists('IPS_InstanceExists') || !@IPS_InstanceExists($instanceId)) {
            return ['valid' => false, 'reason' => $this->Translate('The selected notification target does not exist.')];
        }

        $instance = @IPS_GetInstance($instanceId);
        $moduleInfo = is_array($instance['ModuleInfo'] ?? null) ? $instance['ModuleInfo'] : [];
        if ((int) ($moduleInfo['ModuleType'] ?? -1) !== 6) {
            return ['valid' => false, 'reason' => $this->Translate('The selected object is not a Symcon visualization instance.')];
        }

        return [
            'valid' => true,
            'name' => function_exists('IPS_GetName') ? (string) @IPS_GetName($instanceId) : (string) $instanceId,
            'moduleName' => (string) ($moduleInfo['ModuleName'] ?? $this->Translate('Visualization'))
        ];
    }

    private function limitSymconNotificationLength(string $value, int $limit): string
    {
        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false || count($characters) <= $limit) {
            return $value;
        }

        return implode('', array_slice($characters, 0, $limit - 1)) . '…';
    }

    private function sendSymconNotification(int $instanceId, string $title, string $text): bool
    {
        // VISU_PostNotification limits title to 32 and text to 256
        // characters. Enforce this for every notification, including future
        // translations, without cutting multi-byte characters in half.
        $title = $this->limitSymconNotificationLength($title, 32);
        $text = $this->limitSymconNotificationLength($text, 256);

        if (($this->notificationTargetInfo($instanceId)['valid'] ?? false) !== true) {
            $this->LogMessage($this->Translate('The configured notification target is not a valid visualization instance.'), KL_WARNING);
            return false;
        }

        try {
            if (function_exists('VISU_PostNotification') && @VISU_PostNotification($instanceId, $title, $text, 'Info', 0) !== false) {
                return true;
            }
        } catch (Throwable $e) {
            $this->SendDebug('Notification VISU', $e->getMessage(), 0);
        }

        try {
            if (function_exists('WFC_PushNotification') && @WFC_PushNotification($instanceId, $title, $text, '', 0) !== false) {
                return true;
            }
        } catch (Throwable $e) {
            $this->SendDebug('Notification WFC', $e->getMessage(), 0);
        }

        $this->LogMessage($this->Translate('Notification could not be sent. Check the selected visualization and registered mobile devices.'), KL_WARNING);
        return false;
    }
}
