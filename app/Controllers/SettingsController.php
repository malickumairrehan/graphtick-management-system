<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Services\BackupService;
use App\Services\NetworkService;

final class SettingsController extends BaseController
{
    public function index(): void
    {
        $this->superAdmin();
        $settings = [];
        foreach (Database::fetchAll('SELECT * FROM settings') as $row) $settings[$row['key']] = $row['value'];
        $backups = array_map('basename', glob(PUBLIC_PATH . '/backups/*.sql') ?: []);
        rsort($backups);
        $appUrl = rtrim((string) config('url'), '/');
        $kioskUrl = kiosk_url();
        view('settings/index', compact('settings', 'backups', 'appUrl', 'kioskUrl') + [
            'title' => 'System Settings',
            'httpsEnabled' => strtolower((string) parse_url($appUrl, PHP_URL_SCHEME)) === 'https',
            'installationType' => strtolower((string) parse_url($appUrl, PHP_URL_HOST)) === 'localhost' || in_array(parse_url($appUrl, PHP_URL_HOST), ['127.0.0.1', '::1'], true) ? 'Local' : 'Hosted',
            'apiRecordsUrl' => url('api/attendance/records'),
            'connectionConfig' => [
                'db_host' => (string) env('DB_HOST', ''),
                'db_port' => (string) env('DB_PORT', '3306'),
                'db_name' => (string) env('DB_NAME', ''),
                'db_user' => (string) env('DB_USER', ''),
            ],
        ]);
    }

    public function updateConnection(): void
    {
        $this->superAdmin();
        $this->csrf();

        $appUrl = rtrim(trim((string) ($_POST['app_url'] ?? '')), '/');
        $parts = parse_url($appUrl);
        if ($parts === false || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || empty($parts['host']) || !empty($parts['user']) || !empty($parts['pass'])) {
            flash('error', 'Enter a complete application URL beginning with http:// or https://, without credentials.');
            redirect('settings');
        }

        $host = trim((string) ($_POST['db_host'] ?? ''));
        $port = trim((string) ($_POST['db_port'] ?? '3306'));
        $name = trim((string) ($_POST['db_name'] ?? ''));
        $user = trim((string) ($_POST['db_user'] ?? ''));
        $pass = (string) ($_POST['db_pass'] ?? '');
        if ($pass === '') $pass = (string) env('DB_PASS', '');
        if ($host === '' || strlen($host) > 255 || preg_match('/[\s;\\]/', $host) || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535 || !preg_match('/^[A-Za-z0-9_]+$/', $name) || $user === '') {
            flash('error', 'Enter valid database host, port, name, and username values.');
            redirect('settings');
        }

        try {
            $pdo = new \PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $pass, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_TIMEOUT => 5,
            ]);
            $required = ['roles', 'users', 'people', 'attendance', 'qr_codes', 'settings'];
            $check = $pdo->prepare('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=?');
            $check->execute([$name]);
            $tables = $check->fetchAll(\PDO::FETCH_COLUMN);
            $missing = array_values(array_diff($required, $tables));
            if ($missing) {
                flash('error', 'The new database connected, but required application tables are missing: ' . implode(', ', $missing) . '. No configuration was changed.');
                redirect('settings');
            }

            $envPath = BASE_PATH . '/.env';
            $envLines = [
                'APP_NAME' => (string) env('APP_NAME', 'Seakumb QR Attendance'),
                'APP_URL' => $appUrl,
                'APP_ENV' => (string) env('APP_ENV', 'production'),
                'APP_DEBUG' => ((bool) config('debug', false)) ? 'true' : 'false',
                'APP_KEY' => (string) env('APP_KEY', ''),
                'DB_HOST' => $host,
                'DB_PORT' => $port,
                'DB_NAME' => $name,
                'DB_USER' => $user,
                'DB_PASS' => $pass,
            ];
            $content = '';
            foreach ($envLines as $key => $value) $content .= $key . '="' . addcslashes($value, '"') . '"' . PHP_EOL;
            if (file_put_contents($envPath, $content, LOCK_EX) === false) throw new \RuntimeException('The protected .env file could not be updated. Check server permissions.');
            @chmod($envPath, 0600);
            flash('success', 'Website URL and database connection updated. The application will use the new configuration on the next request.');
        } catch (\Throwable $e) {
            $message = strtolower($e->getMessage());
            flash('error', str_contains($message, 'access denied') ? 'The database server rejected the supplied credentials.' : 'The new database connection failed. No configuration was changed.');
        }
        redirect('settings');
    }
    public function update(): void
    {
        $this->superAdmin();$this->csrf();$allowed=['organization_name'=>'general','timezone'=>'general','deployment_mode'=>'deployment','deployment_environment'=>'deployment','network_interface'=>'deployment','lan_url'=>'deployment','kiosk_identifier'=>'kiosk','last_network_check'=>'deployment','last_working_url'=>'deployment','person_id_prefix'=>'people','person_id_digits'=>'people','late_default_minutes'=>'attendance','low_attendance_threshold'=>'attendance','allow_holiday_scan'=>'attendance','qr_size'=>'qr','qr_prefix'=>'qr','scanner_success_sound'=>'qr','public_kiosk_enabled'=>'kiosk','kiosk_title'=>'kiosk','kiosk_location'=>'kiosk','kiosk_auto_start'=>'kiosk','kiosk_confirmation_seconds'=>'kiosk','kiosk_access_key'=>'kiosk','notification_email_enabled'=>'notifications','notification_email_provider'=>'notifications','notification_email_from'=>'notifications'];
        foreach($allowed as $key=>$group){$value=trim((string)($_POST[$key]??''));if($key==='timezone'&&!in_array($value,\DateTimeZone::listIdentifiers(),true)){flash('error','Choose a valid IANA timezone.');redirect('settings');}if($key==='deployment_mode'&&!in_array($value,['local','online','hybrid'],true))$value='local';if($key==='deployment_environment'&&!in_array($value,['test','production'],true))$value='test';if($key==='lan_url'&&$value!==''){ $parts=parse_url($value);if($parts===false||!in_array(strtolower((string)($parts['scheme']??'')),['http','https'],true)||empty($parts['host'])||!empty($parts['user'])||!empty($parts['pass'])){flash('error','Enter a valid LAN URL without credentials.');redirect('settings');}}if($key==='kiosk_identifier'&&$value!==''&&!preg_match('/^[A-Za-z0-9._-]{1,80}$/',$value)){flash('error','Kiosk identifier may contain only letters, numbers, dots, underscores, and hyphens.');redirect('settings');}Database::execute('INSERT INTO settings (`key`,`value`,group_name) VALUES (?,?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`),group_name=VALUES(group_name)',[$key,$value,$group]);}
        try{$logo=upload_file('organization_logo','uploads/logos',['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'],5242880);if($logo)Database::execute('INSERT INTO settings (`key`,`value`,group_name) VALUES (?,?,"general") ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', ['organization_logo',$logo]);}catch(\Throwable $e){flash('error',$e->getMessage());redirect('settings');}
        activity('System Settings Updated','settings');flash('success','Settings saved. Sign in again if the time zone was changed.');redirect('settings');
    }
    public function networkDetect(): void
    {
        $this->superAdmin();
        $this->json(['success' => true, 'network' => NetworkService::detect()]);
    }
    public function backup(): void
    {
        $this->superAdmin();$this->csrf();try{$file=(new BackupService())->create();flash('success',"Backup created: {$file}");}catch(\Throwable $e){flash('error',$e->getMessage());}redirect('settings');
    }
    public function downloadBackup(): void
    {
        $this->superAdmin();$name=basename($_GET['file']??'');$file=PUBLIC_PATH.'/backups/'.$name;if(!$name||!is_file($file)){flash('error','Backup not found.');redirect('settings');}header('Content-Type:application/sql');header('Content-Disposition:attachment; filename="'.$name.'"');readfile($file);exit;
    }
    public function restore(): void
    {
        $this->superAdmin();$this->csrf();if(empty($_FILES['backup']['name'])||strtolower(pathinfo($_FILES['backup']['name'],PATHINFO_EXTENSION))!=='sql'){flash('error','Upload a valid .sql backup file.');redirect('settings');}try{(new BackupService())->restore($_FILES['backup']['tmp_name']);flash('success','Database restored successfully. You may need to sign in again.');}catch(\Throwable $e){flash('error',$e->getMessage());}redirect('settings');
    }
}

