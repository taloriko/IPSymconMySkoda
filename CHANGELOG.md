# Changelog

## 1.11.3 – Deaktivierte Fahrzeugdienste erkennbar

- Meldet Škoda `VEHICLE_STATUS_DISABLED`, `ODOMETER_DISABLED` oder `PARKING_POSITION_DISABLED`, etwa nach abgelaufenem Car Connect-Fernzugriff, werden die betroffenen Variablen in Symcon deaktiviert und dadurch in Konsole und Visualisierung ausgegraut. Ihr letzter Wert bleibt erhalten.
- Betroffen sind die festen Variablen des jeweiligen Bereichs und automatisch erkannte Felder (`APIStatus…`, `APIOdometer…`, `APIParkingPosition…`).
- Sobald die Daten wieder geliefert werden, aktiviert das Modul nur die Variablen wieder, die es selbst deaktiviert hat. Von Hand deaktivierte Variablen und ein manuelles Wiederaktivieren während der Störung bleiben unangetastet.
- Warnhinweis im Formular nennt das Ausgrauen.

## 1.11.2 – Prüfung von FIN und API-Token

- API-Token wird vor dem ersten Abruf auf Plausibilität geprüft: Leerzeichen oder Zeilenumbrüche im Token, mitkopiertes `X-API-Key:`/`Bearer`, Anführungszeichen, Nicht-ASCII-Zeichen, eine FIN im Tokenfeld und weniger als 16 Zeichen werden mit konkretem Hinweis abgelehnt. Škoda dokumentiert kein Schlüsselformat; geprüft werden daher nur Werte, die nie funktionieren können.
- Verbindungsrückmeldung nennt die konkrete Ursache (z. B. FIN mit 16 statt 17 Zeichen) statt nur „FIN oder API-Token fehlt oder ist ungültig“.
- Dokumentierte API-Fehler `api-key-expired` (401) und `api-key-not-authorized` (403) sowie ein abgelehnter Token (401) werden verständlich gemeldet und setzen Status 201 statt 202.
- FIN-Feld im Formular akzeptiert Kleinbuchstaben, die das Modul ohnehin in Großbuchstaben umwandelt.
- README: Statustabelle an das Verhalten von 1.11.1 angepasst (fehlende OpenAPI-Operation setzt keinen Fehlerstatus mehr).

## 1.11.1 – Konsolidierung

- Befehlsstatus meldet eine angenommene API-Anfrage jetzt als „Angenommen: …“ statt „Bestätigt: …“. Die Annahme durch die API ist keine Ausführungsbestätigung aus dem Fahrzeug; der Text sagt das jetzt selbst.
- `MSKODA_SetChargeMode` meldet einen nicht unterstützten Lademodus wie alle anderen Befehle als abgelehnten Befehl („Befehl abgelehnt: Lademodus - …“).
- Fehlt die OpenAPI-Definition für Ladelimit oder Lademodus, wird nur der Befehl abgelehnt. Der Instanzstatus springt dadurch nicht mehr auf „Verbindung fehlgeschlagen“.
- Deutsche Beschriftung „Fahrzeugbilder aktualisieren“ korrigiert.
- Interne Vereinheitlichung ohne Änderung an Variablen, Idents, Positionen oder Darstellungen: gemeinsame Helfer für FIN, Fahrzeugpfad, Zugangsdaten-Fingerprint und gespeicherte Fahrzeugantwort; doppelte Rücksetz- und Darstellungslogik zusammengeführt; ungenutzter Code und 15 ungenutzte Übersetzungen entfernt.
- Prüfungen: `tests/run_all.sh` als gemeinsamer Einstieg für Pipeline und lokale Ausführung, neuer Test `command_consistency.php`, Strukturprüfung erkennt ungenutzte Übersetzungen. Veraltete Datei `tests/README_new.md` entfernt.

## 1.11.0 – MyŠkoda Public API 1.3.0

- `requiresSpin` wird je Fahrzeugoperation ausgewertet: Die S-PIN wird nur bei Bedarf verlangt und übertragen. Bei älteren Antworten ohne dieses Feld bleibt der Standheizungsstart S-PIN-pflichtig.
- AC-Ladestrom über `setChargingCurrent` einstellen: fahrzeugabhängig `REDUCED`/`MAXIMUM` oder 5, 10, 13 beziehungsweise 32 A. Die vorhandenen Ladestromvariablen werden bei passender Freigabe bedienbar; zusätzlich stehen `MSKODA_SetChargingCurrent` und `MSKODA_SetMaxChargingCurrent` bereit.
- Unterstützte Parameter werden aus der offiziellen Objektliste `vehicleDependentParameters` gelesen. Leere, fehlende oder mehrdeutige Ladestromfreigaben werden vor dem Senden abgelehnt; String-Einträge werden weiterhin toleriert.
- Ladestatus `ChargingState` an Position 330 als übersetzter Klartext, beispielsweise „Laden aktiv“ oder „Ladefehler“. Bestehende Werte und alte Modul-Standarddarstellungen werden beim Übernehmen der Konfiguration umgestellt; eigene Präsentationen, Namen und Positionen bleiben erhalten.
- `ChargingState` bleibt ein String mit unverändertem Ident, enthält jedoch jetzt den übersetzten Text. Skripte mit Vergleichen auf die bisherigen API-Codes müssen angepasst werden; die Rohantwort bleibt unverändert.
- Automatisierte Prüfungen für S-PIN-Anforderungen, Ladestromfreigaben und HTTP-Ergebnisse sowie deutsche Statusanzeigen und Bestandsmigration ergänzt. Bestehende praktische Fahrzeugnachweise werden dadurch nicht erweitert.

## 1.10.0 – MyŠkoda Public API 1.2.0

- Neuer Ladestatus `CHARGING_ERROR` wird als Ladefehler angezeigt und als nicht aktiver Ladevorgang behandelt.
- Neue Variable `ChargingErrorReason` für die API-Ladefehlerursache (z. B. `NO_GRID_VOLTAGE`, `ERROR_LOCK`, `ERROR_CHARGING_SYSTEM`), einschließlich Rücksetzen bei behobenem Ladefehler.
- Standheizungsstart berücksichtigt `vehicle.operations[].vehicleDependentParameters`: `targetTemperature` und `startMode` werden nur bei ausdrücklicher Fahrzeugfreigabe übertragen, sonst ausschließlich die S-PIN.
- Vorhandene Idents bleiben unverändert; ältere API-Antworten ohne Freigabeliste bleiben kompatibel.

## Initiale Veröffentlichung

- Push-Titel und -Text für deaktivierte Fahrzeugdienste auf die Symcon-Limits von 32/256 Zeichen verkürzt; zusätzliche UTF-8-sichere Begrenzung für alle Benachrichtigungen. Ausführliche Warnung bleibt in der Instanz.
- Automatische Prüfung deaktivierter Fahrzeugdienste unmittelbar nach jeder erfolgreichen API-Antwort, unabhängig von späteren Variablenfehlern. Mitteilungsbereich zeigt den Versandstatus. Alte Versandmerker werden einmalig bei der Migration auf 1.9.7 neu bewertet.
- Eigener, standardmäßig deaktivierter Schalter `NotifyDisabledVehicleServices` im Bereich Mitteilungen; unabhängig von `NotifyKeyExpiry`. Deaktivieren unterdrückt ausschließlich den Versand, nicht die Warnung oder das Merken einer bestehenden Störung.
- Interner Versandmerker für deaktivierte Fahrzeugdienste: nach erfolgreicher Info-Mitteilung gesetzt, erst bei tatsächlicher Wiederkehr aller betroffenen Fahrzeugdaten zurückgesetzt. Vor dem Update bestehende Fehler werden erkannt.
- Info-Mitteilungen zu Škoda-seitig deaktivierten Fahrzeugdiensten werden unabhängig von der API-Key-Ablaufwarnung versendet und beim Modulupdate auch anhand einer gültigen gespeicherten Fahrzeugantwort geprüft.
- Erkennung von Škoda-seitig deaktivierten Fahrzeugdiensten anhand der API-Teilfehler: Warnung direkt beim API-Token und optionale einmalige Info-Mitteilung über die konfigurierte Visualisierung. Die betroffenen Werte werden nicht mehr aktualisiert; ein abgelaufener Car Connect-Fernzugriff wird nur als mögliche Ursache genannt.
- Die Instanzkonfiguration bietet unabhängige Schalter für Diagnose, Ladeorte und FIN-Daten inklusive Variablen-Richtwerten und konkreter Ladeort-Vorschau.
- Kopfzeile mit dynamischer Instanzbezeichnung, geliefertem Fahrzeugnamen und Kennzeichen (ohne FIN); passendes vorhandenes Fahrzeugbild linksbündig mit 240 px Breite (Basisbild zuerst, sonst verfügbare Ansicht).
- Anbindung eines Škoda-Fahrzeugs je Instanz über die offizielle MyŠkoda Public API mit FIN/VIN und API-Key.
- Fahrzeug-, Lade-, Kraftstoff-, Klima-, Standort- und Statusdaten als Symcon-Variablen mit festen Idents für bekannte Datenpunkte und deutschen Anzeigen.
- Fahrzeugbezogene Variablen werden angelegt, sobald das zugehörige API-Feld vorhanden und nicht `null` ist. Zusätzliche skalare API-Felder werden automatisch als weitere Lesewerte erfasst.
- Ladezustand, Reichweiten, Ladeleistung, Ladegeschwindigkeit, Ladelimit, Lademodi sowie Anschluss- und Verriegelungszustand des Ladesteckers.
- Optional erweiterte Ladeortvariablen für gespeicherte Profile, Einstellungen, Ladezeiten und Timer mit eindeutigen Idents und Symcon-Icons/Darstellungen; die Erstanlage wird separat über `ShowChargingLocations` gesteuert.
- Ladeortvariablen verwenden direkte Idents wie `ChargingProfile1Name`; andere dynamische API-Idents bleiben unverändert.
- Kompakte, mobilgeeignete Anzeigenamen für neue Ladeort-Variablen: kurze Ladeortkennung zuerst (z. B. `LO1 · Ziel-SoC`), bevorzugte Ladezeitfenster als `Zeit1` statt `Z1` (z. B. `LO1 · Start Zeit1`) und Timer ausgeschrieben mit `Timer1`. Bestehende Objektnamen bleiben erhalten; Idents und Variablentypen unverändert.
- Tankfüllstand, gemeldeter SoC des primären Antriebs, Kraftstoff- und Gesamtreichweite sowie Fahrzeug- und Antriebstypen, soweit vom Fahrzeug geliefert.
- Klimastatus, Solltemperatur und geschätzter Zeitpunkt zum Erreichen der Zieltemperatur. Bei ausgeschalteter Klimatisierung wird eine gewählte Solltemperatur bis zum nächsten Start lokal vorgemerkt.
- Zyklischer Fahrzeugabruf mit Berücksichtigung von API-Kontingent und Wartezeiten. Fehlende oder mit `null` gelieferte Fahrzeugfelder lassen vorhandene Werte im Regelfall unverändert und sind keine Bestätigung eines aktuellen Fahrzeugzustands.
- Remote-Steuerung von Laden, Ladelimit, Lademodus und Klimatisierung. Variablenaktionen zeigen den gewünschten Wert während der Übertragung und stellen bei Ablehnung den vorherigen Wert wieder her.
- Standheizung als bedienbare Variable bei geliefertem Status, Remote-Freigabe, hinterlegter S-PIN und angebotenen Start-/Stopp-Operationen. Der Start überträgt die S-PIN und nur bei entsprechend gelieferten Fahrzeugdaten eine Zieltemperatur.
- PHP-Funktionen zum Lesen und Übertragen von Ladeprofilen sowie zum Starten und Stoppen von Standheizung und aktiver Lüftung. Die Standheizungsdauer ist ein Lesewert; die PHP-Parameter für Dauer und Modus verändern den Startbefehl nicht.
- Optionale Diagnosevariablen für API-Key-Gültigkeit, Restkontingent, Teilfehler, Befehlsstatus und API-Informationen. Normale Fahrzeugdaten und Bedienung sind von dieser Option unabhängig.
- Lokales Fahrzeugbild sowie bis zu fünf weitere verfügbare Außen- und Innenansichten als Bildmedien unterhalb der Instanz.
- Lokale FIN-/VIN-Interpretation mit 17 optionalen Informationsvariablen; die Auswertung ist keine offizielle Fahrzeugstammdatenquelle.
- Optionale einmalige Archivierung von Ladezustand, Ladelimit, Ladeleistung und Kilometerstand, wenn alle vier Variablen vorhanden sind. Optionale Mitteilungen zum Ablauf des API-Keys.
- Benutzerdiagnose über Instanzstatus, gespeicherte Fahrzeugantwort und Symcon-Debugausgaben. Die API-Annahme eines Befehls ist keine Bestätigung seiner Ausführung im Fahrzeug.
- Vorhandene Variablen werden nicht automatisch gelöscht oder auf einen anderen Typ umgestellt. Die reguläre Registrierung erhält ihre Metadaten; die begrenzte Anpassung generischer API-Namen und Darstellungen ist in der Modul-Dokumentation beschrieben.
- Automatisierte Struktur-, Schnittstellen- und Laufzeitprüfungen sowie eine getrennte Matrix praktischer Fahrzeugnachweise.
