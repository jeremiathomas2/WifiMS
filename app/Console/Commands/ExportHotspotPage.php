<?php

namespace App\Console\Commands;

use App\Models\Package;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportHotspotPage extends Command
{
    protected $signature = 'hotspot:export-html
                            {--output=storage/app/hotspot/login.html : Destination for the generated HTML file}';

    protected $description = 'Generate the self-contained RouterOS captive portal login.html';

    public function handle(): int
    {
        $packages = Package::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        $html = view('hotspot.standalone', [
            'company' => Setting::get('company.name', config('app.name', 'OnLink Net')),
            'currency' => (string) Setting::get('payment.currency', config('payment.currency', 'TZS')),
            'packages' => $packages,
            'contact' => [
                'phone' => 'SUPPORT_PHONE',
                'whatsapp' => 'WHATSAPP_NUMBER',
                'email' => 'SUPPORT_EMAIL',
                'address' => 'OFFICE_ADDRESS',
                'hours' => 'SUPPORT_HOURS',
                'terms' => 'TERMS_NOTE: replace these placeholders before production use.',
            ],
        ])->render();

        $path = $this->resolvePath((string) $this->option('output'));

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $html);

        $this->info("Captive portal page written to: {$path}");
        $this->line('Upload this file to the MikroTik hEX under /files and set the hotspot login-url to http://<router-ip>/login.html');

        return self::SUCCESS;
    }

    private function resolvePath(string $output): string
    {
        if (str_starts_with($output, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $output) === 1) {
            return $output;
        }

        return base_path($output);
    }
}
