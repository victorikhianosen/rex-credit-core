<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use RuntimeException;

class RexPayPgpService
{
    private string $gpgBin;

    public function __construct()
    {
        $this->gpgBin = config('rexpay.gpg_bin', '/usr/bin/gpg');
    }

    public function encrypt(string $plaintext, string $publicKey): string
    {
        return $this->withTempDir(function (string $dir) use ($plaintext, $publicKey) {
            file_put_contents("{$dir}/pubkey.asc", $publicKey);

            $this->gpg($dir, ['--import', "{$dir}/pubkey.asc"]);

            $colons    = $this->gpg($dir, ['--list-keys', '--with-colons']);
            $recipient = $this->extractFingerprint($colons);

            if (!$recipient) {
                throw new RuntimeException('Could not extract PGP key fingerprint for encryption');
            }

            $cmd = array_merge(
                [
                    $this->gpgBin,
                    '--homedir',
                    $dir,
                    '--no-tty',
                    '--batch',
                    '--yes',
                    '--trust-model',
                    'always',
                    '--recipient',
                    $recipient,
                    '--armor',
                    '--encrypt'
                ],
            );
            $escaped = implode(' ', array_map('escapeshellarg', $cmd));

            $proc = proc_open($escaped, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

            if (!\is_resource($proc)) {
                throw new RuntimeException('Failed to start GPG process');
            }

            fwrite($pipes[0], $plaintext);
            fclose($pipes[0]);

            $encrypted = stream_get_contents($pipes[1]);
            $errors    = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            $code = proc_close($proc);

            if ($code !== 0) {
                Log::error('GPG error', ['output' => $errors, 'code' => $code]);
                throw new RuntimeException('GPG encryption failed: ' . $errors);
            }

            if (empty($encrypted)) {
                throw new RuntimeException('PGP encryption produced no output');
            }

            return $encrypted;
        });
    }

    public function decrypt(string $ciphertext, string $privateKey, string $passphrase = ''): string
    {
        return $this->withTempDir(function (string $dir) use ($ciphertext, $privateKey, $passphrase) {
            file_put_contents("{$dir}/privkey.asc", $privateKey);

            $this->gpg($dir, [
                '--batch',
                '--yes',
                '--pinentry-mode',
                'loopback',
                '--passphrase',
                $passphrase,
                '--import',
                "{$dir}/privkey.asc",
            ]);

            file_put_contents("{$dir}/encrypted.asc", $ciphertext);

            $this->gpg($dir, [
                '--batch',
                '--yes',
                '--pinentry-mode',
                'loopback',
                '--passphrase',
                $passphrase,
                '--output',
                "{$dir}/decrypted.txt",
                '--decrypt',
                "{$dir}/encrypted.asc",
            ]);

            if (!file_exists("{$dir}/decrypted.txt")) {
                throw new RuntimeException('PGP decryption produced no output');
            }

            return file_get_contents("{$dir}/decrypted.txt");
        });
    }

    private function gpg(string $home, array $args): string
    {
        $cmd     = array_merge([$this->gpgBin, '--homedir', $home, '--no-tty'], $args);
        $escaped = implode(' ', array_map('escapeshellarg', $cmd));
        $output  = [];
        $code    = 0;

        exec($escaped . ' 2>&1', $output, $code);
        $result = implode("\n", $output);

        if ($code !== 0) {
            Log::error('GPG error', ['cmd' => $escaped, 'output' => $result, 'code' => $code]);
            throw new RuntimeException('GPG operation failed: ' . $result);
        }

        return $result;
    }

    private function extractFingerprint(string $colonsOutput): ?string
    {
        foreach (explode("\n", $colonsOutput) as $line) {
            $parts = explode(':', $line);
            if (($parts[0] ?? '') === 'fpr' && !empty($parts[9])) {
                return $parts[9];
            }
        }
        return null;
    }

    private function withTempDir(callable $callback): mixed
    {
        $dir = sys_get_temp_dir() . '/rexpay_pgp_' . bin2hex(random_bytes(8));
        mkdir($dir, 0700, true);

        try {
            return $callback($dir);
        } finally {
            $this->rmDir($dir);
        }
    }

    private function rmDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($dir);
    }
}
