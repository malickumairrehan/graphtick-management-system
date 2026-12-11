<?php $kioskKey = trim((string) ($settings['kiosk_access_key'] ?? '')); ?>
<div class="row">
    <div class="col-lg-8">
        <div class="card card-info card-outline">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-globe mr-2"></i>Website &amp; Connection Configuration</h3></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-8"><label>Application URL</label><input class="form-control" value="<?= e($appUrl) ?>" readonly></div>
                    <div class="form-group col-md-4"><label>Installation Type</label><input class="form-control" value="<?= e($installationType) ?>" readonly></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>HTTPS Status</label><input class="form-control" value="<?= $httpsEnabled ? 'Enabled â€” suitable for hosted camera access' : 'Not enabled â€” use HTTPS for hosted mobile camera access' ?>" readonly></div>
                    <div class="form-group col-md-6"><label>Attendance API Endpoint</label><input class="form-control" value="<?= e($apiRecordsUrl) ?>" readonly></div>
                </div>
                <small class="text-muted">The application uses its configured URL and relative routes. Database credentials are stored only in the protected server environment file and are never sent to browsers or kiosks.</small>
            </div>
        </div>
        <div class="card card-warning card-outline">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-server mr-2"></i>Website Domain &amp; Database Configuration</h3></div>
            <div class="card-body">
                <p class="small text-muted">Use this protected form when moving this installation to a hosted domain, subdomain, or another compatible MySQL/MariaDB database. The new database is tested first; missing required tables are rejected and the current configuration is preserved.</p>
                <form method="post" action="<?= url('settings/connection') ?>" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="form-group"><label>Application / Website URL</label><input class="form-control" name="app_url" value="<?= e($appUrl) ?>" required><small class="form-text text-muted">Example: https://graphtick.com or the correct local network URL. Use HTTPS for hosted camera access.</small></div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Database Host</label><input class="form-control" name="db_host" value="<?= e($connectionConfig['db_host'] ?? '') ?>" required></div>
                        <div class="form-group col-md-2"><label>Port</label><input class="form-control" name="db_port" value="<?= e($connectionConfig['db_port'] ?? '3306') ?>" required></div>
                        <div class="form-group col-md-4"><label>Database Name</label><input class="form-control" name="db_name" value="<?= e($connectionConfig['db_name'] ?? '') ?>" required></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-5"><label>Database Username</label><input class="form-control" name="db_user" value="<?= e($connectionConfig['db_user'] ?? '') ?>" required></div>
                        <div class="form-group col-md-7"><label>New Database Password</label><input class="form-control" type="password" name="db_pass" autocomplete="new-password" placeholder="Leave blank to keep the current password"><small class="form-text text-muted">The password is tested and stored only in the protected server environment file.</small></div>
                    </div>
                    <button class="btn btn-warning" type="submit"><i class="fas fa-plug mr-1"></i> Test &amp; Apply Website/Database Configuration</button>
                </form>
            </div>
        </div>
        <form method="post" action="<?= url('settings') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="card card-secondary card-outline">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-network-wired mr-2"></i>Deployment &amp; Network Configuration</h3></div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-4"><label>Deployment Mode</label><select class="form-control" name="deployment_mode"><option value="local" <?= ($settings['deployment_mode'] ?? 'local') === 'local' ? 'selected' : '' ?>>Local Wi-Fi / LAN</option><option value="online" <?= ($settings['deployment_mode'] ?? '') === 'online' ? 'selected' : '' ?>>Online Hosting / Domain</option><option value="hybrid" <?= ($settings['deployment_mode'] ?? '') === 'hybrid' ? 'selected' : '' ?>>Hybrid Local Kiosk + Online Server</option></select></div>
                        <div class="form-group col-md-4"><label>Environment</label><select class="form-control" name="deployment_environment"><option value="test" <?= ($settings['deployment_environment'] ?? 'test') === 'test' ? 'selected' : '' ?>>Test</option><option value="production" <?= ($settings['deployment_environment'] ?? '') === 'production' ? 'selected' : '' ?>>Production</option></select></div>
                        <div class="form-group col-md-4"><label>Kiosk Identifier</label><input class="form-control" name="kiosk_identifier" value="<?= e($settings['kiosk_identifier'] ?? '') ?>" placeholder="e.g. main-entrance-01"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Selected Network Interface</label><input id="networkInterface" class="form-control" name="network_interface" value="<?= e($settings['network_interface'] ?? '') ?>" readonly></div>
                        <div class="form-group col-md-6"><label>Last Verified LAN URL</label><input id="lanUrl" class="form-control" name="lan_url" value="<?= e($settings['lan_url'] ?? '') ?>" placeholder="Detected URL appears here"></div>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="detectNetworkSettings"><i class="fas fa-sync-alt mr-1"></i> Refresh Network Configuration</button>
                    <span id="networkStatus" class="small text-muted ml-2">Last check: <?= e($settings['last_network_check'] ?? 'Not checked') ?></span>
                    <p class="small text-muted mt-2 mb-0">Detection is read-only and describes this PHP server. It cannot change a kiosk device's Wi-Fi, DHCP reservation, firewall, or router settings. Save the selected result only after verifying it.</p>
                </div>
            </div>
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Organization & Attendance Rules</h3>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label>Organization Name</label>
                            <input class="form-control" name="organization_name"
                                value="<?= e($settings['organization_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="timezone">Time Zone</label>
                            <select class="form-control" name="timezone" id="timezone" required>
                                <?php $currentTimezone = $settings['timezone'] ?? 'UTC'; $timezones = \DateTimeZone::listIdentifiers(); ?>
                                <?php foreach ($timezones as $timezone): ?>
                                    <option value="<?= e($timezone) ?>" <?= $timezone === $currentTimezone ? 'selected' : '' ?>><?= e($timezone) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="detectTimezone"><i class="fas fa-location-arrow mr-1"></i> Detect my timezone</button>
                            <small id="timezoneDetection" class="form-text text-muted">Your browser timezone will be detected when this page opens.</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Organization Logo</label>
                        <input type="file" class="form-control-file" name="organization_logo"
                            accept="image/png,image/jpeg,image/webp">
                        <img src="<?= e(brand_logo_url()) ?>" class="mt-2 brand-logo-preview" alt="GraphTick logo preview">
                    </div>

                    <hr>
                    <h5>Person ID Rules</h5>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Person ID Prefix</label><input class="form-control"
                                name="person_id_prefix" value="<?= e($settings['person_id_prefix'] ?? 'PER') ?>"></div>
                        <div class="form-group col-md-6"><label>Number of Digits</label><input type="number" min="3"
                                max="10" class="form-control" name="person_id_digits"
                                value="<?= e($settings['person_id_digits'] ?? '6') ?>"></div>
                    </div>

                    <hr>
                    <h5>Attendance & Alert Rules</h5>
                    <div class="form-row">
                        <div class="form-group col-md-4"><label>Default Late Threshold</label>
                            <div class="input-group"><input type="number" min="0" class="form-control"
                                    name="late_default_minutes"
                                    value="<?= e($settings['late_default_minutes'] ?? '10') ?>">
                                <div class="input-group-append"><span class="input-group-text">min</span></div>
                            </div>
                        </div>
                        <div class="form-group col-md-4"><label>Low Attendance Alert</label>
                            <div class="input-group"><input type="number" min="1" max="100" class="form-control"
                                    name="low_attendance_threshold"
                                    value="<?= e($settings['low_attendance_threshold'] ?? '75') ?>">
                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                            </div>
                        </div>
                        <div class="form-group col-md-4"><label>Allow Holiday Scans</label><select class="form-control"
                                name="allow_holiday_scan">
                                <option value="0" <?= ($settings['allow_holiday_scan'] ?? '0') === '0' ? 'selected' : '' ?>>No</option>
                                <option value="1" <?= ($settings['allow_holiday_scan'] ?? '0') === '1' ? 'selected' : '' ?>>Yes</option>
                            </select></div>
                    </div>

                    <hr>
                    <h5>QR Settings</h5>
                    <div class="form-row">
                        <div class="form-group col-md-4"><label>QR Image Size</label>
                            <div class="input-group"><input type="number" min="180" max="800" class="form-control"
                                    name="qr_size" value="<?= e($settings['qr_size'] ?? '300') ?>">
                                <div class="input-group-append"><span class="input-group-text">px</span></div>
                            </div>
                        </div>
                        <div class="form-group col-md-4"><label>QR Payload Prefix</label><input class="form-control"
                                name="qr_prefix" value="<?= e($settings['qr_prefix'] ?? 'UQAMS:') ?>"></div>
                        <div class="form-group col-md-4"><label>Success Sound</label><select class="form-control"
                                name="scanner_success_sound">
                                <option value="1" <?= ($settings['scanner_success_sound'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= ($settings['scanner_success_sound'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                            </select></div>
                    </div>

                    <hr>
                    <div class="d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">Public Attendance Kiosk</h5><span class="badge badge-info">Self-service
                            scanner</span>
                    </div>
                    <p class="text-muted small mt-2">This separate page allows people to scan their own QR cards without
                        signing into the administration panel.</p>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Kiosk Status</label>
                            <select class="form-control" name="public_kiosk_enabled">
                                <option value="1" <?= ($settings['public_kiosk_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= ($settings['public_kiosk_enabled'] ?? '1') === '0' ? 'selected' : '' ?>>Disabled</option>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Automatic Camera Start</label>
                            <select class="form-control" name="kiosk_auto_start">
                                <option value="1" <?= ($settings['kiosk_auto_start'] ?? '1') === '1' ? 'selected' : '' ?>>
                                    Enabled</option>
                                <option value="0" <?= ($settings['kiosk_auto_start'] ?? '1') === '0' ? 'selected' : '' ?>>
                                    Disabled</option>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Confirmation Duration</label>
                            <div class="input-group"><input type="number" min="3" max="20" class="form-control"
                                    name="kiosk_confirmation_seconds"
                                    value="<?= e($settings['kiosk_confirmation_seconds'] ?? '5') ?>">
                                <div class="input-group-append"><span class="input-group-text">sec</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Kiosk Page Title</label><input class="form-control"
                                name="kiosk_title" value="<?= e($settings['kiosk_title'] ?? 'Attendance Kiosk') ?>"
                                placeholder="Attendance Kiosk"></div>
                        <div class="form-group col-md-6"><label>Scanner Location</label><input class="form-control"
                                name="kiosk_location" value="<?= e($settings['kiosk_location'] ?? 'Main Entrance') ?>"
                                placeholder="Main Entrance"></div>
                    </div>
                    <div class="form-group">
                        <label>Optional Kiosk Access Key</label>
                        <div class="input-group">
                            <input id="kioskAccessKey" class="form-control" name="kiosk_access_key"
                                value="<?= e($kioskKey) ?>" maxlength="120" autocomplete="off"
                                placeholder="Leave blank for a fully public kiosk URL">
                            <div class="input-group-append"><button id="generateKioskKey" type="button"
                                    class="btn btn-outline-secondary"><i class="fas fa-random mr-1"></i>
                                    Generate</button></div>
                        </div>
                        <small class="text-muted">When set, only the complete URL containing this key can activate the
                            kiosk. This is recommended for a dedicated entrance device.</small>
                    </div>
                </div>
                <div class="card card-info card-outline mt-3"><div class="card-header"><h3 class="card-title"><i class="fas fa-envelope mr-2"></i>Notification Email Provider</h3></div><div class="card-body"><div class="form-row"><div class="form-group col-md-4"><label>Enabled</label><select class="form-control" name="notification_email_enabled"><option value="0" <?= ($settings['notification_email_enabled'] ?? '0') === '0' ? 'selected' : '' ?>>Disabled</option><option value="1" <?= ($settings['notification_email_enabled'] ?? '0') === '1' ? 'selected' : '' ?>>Enabled</option></select></div><div class="form-group col-md-4"><label>Provider</label><select class="form-control" name="notification_email_provider"><option value="php_mail" <?= ($settings['notification_email_provider'] ?? 'php_mail') === 'php_mail' ? 'selected' : '' ?>>PHP mail()</option><option value="smtp" disabled>SMTP adapter (configure separately)</option></select></div><div class="form-group col-md-4"><label>From address</label><input class="form-control" type="email" name="notification_email_from" value="<?= e($settings['notification_email_from'] ?? 'noreply@localhost') ?>"></div></div><small class="text-muted">Email jobs record submitted/failed status. Submitted means the configured provider accepted the message; it does not prove inbox delivery.</small></div></div>
                <div class="card-footer"><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save
                        Settings</button></div>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card card-success card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-desktop mr-2"></i>Website &amp; Kiosk Configuration</h3>
            </div>
            <div class="card-body">
                <p class="small text-muted">Open this URL on the shared phone, tablet, or computer used for
                    self-attendance.</p>
                <div class="input-group input-group-sm mb-3">
                    <input id="kioskUrl" class="form-control" value="<?= e($kioskUrl) ?>" readonly>
                    <div class="input-group-append"><button id="copyKioskUrl" type="button"
                            class="btn btn-outline-secondary" title="Copy URL"><i class="fas fa-copy"></i></button>
                    </div>
                </div>
                <a id="openKioskUrl" class="btn btn-success btn-block" href="<?= e($kioskUrl) ?>" target="_blank" rel="noopener"><i
                        class="fas fa-external-link-alt mr-1"></i> Open Public Kiosk</a>
                <button type="button" class="btn btn-outline-secondary btn-block mt-2" id="testKioskUrl"><i class="fas fa-plug mr-1"></i> Test Kiosk Connection</button>
                <div id="kioskTestResult" class="small mt-2" role="status"></div>
                <hr>
                <ul class="small text-muted pl-3 mb-0">
                    <li>No administrator login is required.</li>
                    <li>First accepted scan records Time In.</li>
                    <li>Second accepted scan records Time Out.</li>
                    <li>No admin navigation or manual controls are shown.</li>
                </ul>
            </div>
        </div>

        <div class="card card-warning card-outline">
            <div class="card-header">
                <h3 class="card-title">Database Backup</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= url('settings/backup') ?>"><?= csrf_field() ?><button
                        class="btn btn-warning btn-block"><i class="fas fa-database mr-1"></i> Create SQL
                        Backup</button></form>
                <hr>
                <h6>Available Backups</h6>
                <div class="list-group" style="max-height:220px;overflow:auto">
                    <?php foreach ($backups as $b): ?><a class="list-group-item list-group-item-action py-2"
                            href="<?= url('settings/backup/download', ['file' => $b]) ?>"><i
                                class="fas fa-download mr-2"></i><?= e($b) ?></a><?php endforeach; ?>
                    <?php if (!$backups): ?>
                        <div class="text-muted small">No backups created yet.</div><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="card card-danger card-outline">
            <div class="card-header">
                <h3 class="card-title">Restore Database</h3>
            </div>
            <form method="post" action="<?= url('settings/restore') ?>" enctype="multipart/form-data"
                data-confirm="Restoring will replace current database contents with the uploaded SQL backup. Continue?">
                <?= csrf_field() ?>
                <div class="card-body"><input type="file" class="form-control-file" name="backup" accept=".sql"
                        required><small class="text-muted">Use only backups created by this system and from a compatible
                        schema version.</small></div>
                <div class="card-footer"><button class="btn btn-danger btn-block"><i class="fas fa-undo mr-1"></i>
                        Restore SQL Backup</button></div>
            </form>
        </div>
    </div>
</div>
<?php
$pageScript = <<<'HTML'
<script>
document.getElementById('generateKioskKey')?.addEventListener('click', () => {
    const bytes = new Uint8Array(24);
    crypto.getRandomValues(bytes);
    document.getElementById('kioskAccessKey').value = Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
});
document.getElementById('copyKioskUrl')?.addEventListener('click', async () => {
    const input = document.getElementById('kioskUrl');
    try { await navigator.clipboard.writeText(input.value); } catch (error) { input.select(); document.execCommand('copy'); }
    const button = document.getElementById('copyKioskUrl');
    button.innerHTML = '<i class="fas fa-check"></i>';
    setTimeout(() => button.innerHTML = '<i class="fas fa-copy"></i>', 1400);
});
document.getElementById('testKioskUrl')?.addEventListener('click', async () => {
    const result = document.getElementById('kioskTestResult');
    const url = document.getElementById('kioskUrl')?.value;
    if (!result || !url) return;
    result.className = 'small mt-2 text-muted';
    result.textContent = 'Testing kiosk connectionâ€¦';
    try {
        const response = await fetch(url, {credentials: 'same-origin', cache: 'no-store'});
        if (!response.ok) throw new Error();
        result.className = 'small mt-2 text-success';
        result.textContent = 'Kiosk responded successfully. Camera permission is tested when opened on the attendance device.';
    } catch (error) {
        result.className = 'small mt-2 text-danger';
        result.textContent = 'The kiosk URL could not be reached from this browser. Check the application URL, web server, and HTTPS configuration.';
    }
});
document.getElementById('detectNetworkSettings')?.addEventListener('click', async () => {
    const button = document.getElementById('detectNetworkSettings');
    const status = document.getElementById('networkStatus');
    const interfaceField = document.getElementById('networkInterface');
    const lanField = document.getElementById('lanUrl');
    button.disabled = true;
    status.textContent = 'Detecting server networkâ€¦';
    try {
        const response = await fetch('index.php?route=api%2Fnetwork%2Fdetect', {credentials: 'same-origin', headers: {Accept: 'application/json'}, cache: 'no-store'});
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Network detection failed.');
        const network = data.network || {};
        const selected = (network.interfaces || [])[0];
        interfaceField.value = selected ? selected.address + ' â€” ' + selected.label : '';
        lanField.value = (network.recommended_urls || [])[0] || '';
        const accessKey = document.getElementById('kioskAccessKey')?.value.trim() || '';
        const detectedKioskUrl = lanField.value ? lanField.value.replace(/\/$/, '') + '/kiosk.php' + (accessKey ? '?key=' + encodeURIComponent(accessKey) : '') : '';
        const kioskUrlField = document.getElementById('kioskUrl');
        const openKiosk = document.getElementById('openKioskUrl');
        if (detectedKioskUrl && kioskUrlField) { kioskUrlField.value = detectedKioskUrl; if (openKiosk) openKiosk.href = detectedKioskUrl; }
        status.textContent = 'Detected at ' + (network.checked_at || 'now') + (network.reachable ? ' Â· server reachable' : ' Â· reachability not confirmed');
        status.className = 'small text-success ml-2';
    } catch (error) {
        status.textContent = error.message || 'Network detection failed.';
        status.className = 'small text-danger ml-2';
    } finally { button.disabled = false; }
});
(function () {
    const select = document.getElementById('timezone');
    const detectButton = document.getElementById('detectTimezone');
    const message = document.getElementById('timezoneDetection');
    if (!select || !detectButton || !message) return;
    function detectTimezone() {
        const detected = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
        if (detected && Array.from(select.options).some(option => option.value === detected)) {
            select.value = detected;
            message.textContent = 'Detected: ' + detected + '. Save settings to apply it server-side.';
            message.className = 'form-text text-success';
        } else {
            message.textContent = 'Your browser did not expose a supported IANA timezone.';
            message.className = 'form-text text-warning';
        }
    }
    detectButton.addEventListener('click', detectTimezone);
    detectTimezone();
}());
</script>
HTML;
?>

