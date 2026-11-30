<?php

namespace App\Console\Commands;

use App\Models\PublishedSite;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class PublicTunnelCommand extends Command
{
    protected $signature = 'site:tunnel {--port=8000 : The local port where Laravel is running} {--subdomain= : Preferred custom subdomain}';

    protected $description = 'Expose your local Laravel websites to the live public internet using an instant HTTPS tunnel';

    public function handle(): int
    {
        $port = (int) $this->option('port');
        $subdomain = $this->option('subdomain');

        $this->info('====================================================');
        $this->info('  WEBLY.IO - PUBLIC INTERNET TUNNEL');
        $this->info('====================================================');
        $this->line("Preparing public HTTPS tunnel on local port {$port}...");

        $cloudflaredPath = base_path('cloudflared.exe');
        if (file_exists($cloudflaredPath)) {
            $this->line('Launching Cloudflare Quick Tunnel...');
            $process = new Process([$cloudflaredPath, 'tunnel', '--url', "http://127.0.0.1:{$port}"]);
        } else {
            $cmd = ['npx', 'localtunnel', '--port', (string) $port];
            if ($subdomain) {
                $cmd[] = '--subdomain';
                $cmd[] = $subdomain;
            }
            $this->line('Launching tunnel (via npx localtunnel)...');
            $process = new Process($cmd);
        }

        $process->setTimeout(null);
        $process->start();

        $tunnelUrl = null;

        // Read output to get the public URL
        $startedAt = time();
        while ($process->isRunning() && (time() - $startedAt) < 25) {
            $output = $process->getIncrementalOutput();
            if ($output) {
                if (preg_match('/(https:\/\/[a-z0-9\-]+\.trycloudflare\.com)/i', $output, $matches)) {
                    $tunnelUrl = rtrim($matches[1], '/');
                    break;
                }
                if (preg_match('/your url is:\s*(https?:\/\/[^\s]+)/i', $output, $matches)) {
                    $tunnelUrl = rtrim($matches[1], '/');
                    break;
                }
            }
            usleep(250000);
        }

        if ($tunnelUrl) {
            $this->info("\n✓ Live Public URL Active:");
            $this->info("   Main Site: {$tunnelUrl}");
            $this->line("\nPublished Sites currently available on the internet:");
            
            $sites = PublishedSite::with('business')->get();
            if ($sites->isNotEmpty()) {
                foreach ($sites as $site) {
                    $publicSiteUrl = "{$tunnelUrl}/sites/{$site->slug}";
                    $this->line("   - {$site->business->displayName()}: <info>{$publicSiteUrl}</info>");
                }
            } else {
                $this->line("   (No websites published yet. Visit {$tunnelUrl} to create and publish one!)");
            }

            $this->newLine();
            $this->comment("Keep this command running in the background to keep your public link accessible.");
            $this->comment("To set this as your default URL in .env, update: APP_URL={$tunnelUrl}");
            $this->newLine();

            // Continue running
            $process->wait(function ($type, $buffer) {
                $this->output->write($buffer);
            });

            return self::SUCCESS;
        }

        $this->warn("\nLocaltunnel did not return a URL within 20s. Standard public deployment guide is available in README.md.");
        $this->line("You can also run manually in another terminal: npx localtunnel --port 8000");

        return self::SUCCESS;
    }
}
