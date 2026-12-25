<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Browser-based installation wizard for cPanel shared hosting.
 * Steps: Welcome -> Requirements -> Database -> Admin -> Finish
 * No SSH required: .env is written by the wizard itself.
 */
class InstallerController extends Controller
{
    public function welcome()
    {
        if ($this->isInstalled()) {
            return redirect()->route('login');
        }

        return view('installer.welcome');
    }

    public function requirements()
    {
        $checks = [
            'PHP >= 8.3' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'PDO MySQL Extension' => extension_loaded('pdo_mysql'),
            'OpenSSL Extension' => extension_loaded('openssl'),
            'Mbstring Extension' => extension_loaded('mbstring'),
            'Curl Extension' => extension_loaded('curl'),
            'Zip Extension' => extension_loaded('zip'),
            'XML Extension' => extension_loaded('xml'),
            'GD Extension (PDF/images)' => extension_loaded('gd'),
            'Storage Writable (storage/)' => is_writable(storage_path()),
            'Cache Writable (bootstrap/cache/)' => is_writable(base_path('bootstrap/cache')),
        ];

        return view('installer.requirements', [
            'checks' => $checks,
            'allPass' => !in_array(false, $checks, true),
        ]);
    }

    public function databaseForm()
    {
        return view('installer.database');
    }

    public function testDatabase(Request $request)
    {
        abort_if($this->isInstalled(), 403);
        $data = $request->validate([
            'host' => 'required|string',
            'port' => 'required|integer|min:1|max:65535',
            'database' => 'required|string',
            'username' => 'required|string',
            'password' => 'nullable|string',
        ]);

        try {
            $pdo = new \PDO(
                "mysql:host={$data['host']};port={$data['port']};dbname={$data['database']};charset=utf8mb4",
                $data['username'],
                $data['password'] ?? '',
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 10]
            );

            $this->writeEnv($data);
            Artisan::call('config:clear');

            // Run migrations now
            Artisan::call('migrate', ['--force' => true]);

            Setting::set('app.installed_at', now()->toDateTimeString(), 'general');

            return redirect()->route('installer.admin')->with('success', 'Database connected and migrated successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors([
                'connection' => 'Connection failed: ' . $e->getMessage(),
            ]);
        }
    }

    public function adminForm()
    {
        return view('installer.admin');
    }

    public function createAdmin(Request $request)
    {
        abort_if($this->isInstalled(), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|confirmed',
            'company_name' => 'required|string|max:255',
            'company_phone' => 'nullable|string|max:50',
            'company_address' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($data) {
            $admin = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $admin->assignRole('super-admin');

            Setting::set('company.name', $data['company_name'], 'general');
            Setting::set('company.phone', $data['company_phone'] ?? '', 'general');
            Setting::set('company.address', $data['company_address'] ?? '', 'general');
            Setting::set('app.installed', true, 'general');
        });

        return redirect()->route('installer.finish');
    }

    public function finish()
    {
        return view('installer.finish');
    }

    protected function isInstalled(): bool
    {
        try {
            return Setting::get('app.installed', false) === true;
        } catch (\Throwable) {
            return false;
        }
    }

    protected function writeEnv(array $db): void
    {
        $envPath = base_path('.env');
        $env = file_exists($envPath) ? file_get_contents($envPath) : '';

        $replacements = [
            '/^DB_CONNECTION=.*$/m' => 'DB_CONNECTION=mysql',
            '/^DB_HOST=.*$/m' => 'DB_HOST=' . $db['host'],
            '/^DB_PORT=.*$/m' => 'DB_PORT=' . $db['port'],
            '/^DB_DATABASE=.*$/m' => 'DB_DATABASE=' . $db['database'],
            '/^DB_USERNAME=.*$/m' => 'DB_USERNAME=' . $db['username'],
            '/^DB_PASSWORD=.*$/m' => 'DB_PASSWORD=' . ($db['password'] ?? ''),
        ];

        foreach ($replacements as $pattern => $replacement) {
            if (preg_match($pattern, $env)) {
                $env = preg_replace($pattern, $replacement, $env);
            } else {
                $env .= "\n" . $replacement;
            }
        }

        file_put_contents($envPath, $env);
    }
}
