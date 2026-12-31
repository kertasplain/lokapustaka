<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use phpseclib4\Crypt\PublicKeyLoader;
use phpseclib4\Net\SSH2;
use Throwable;

class InlisliteSshClient
{
    /**
     * @param  array{
     *     ssh_host: string,
     *     ssh_port: int,
     *     ssh_username: string,
     *     ssh_auth_type: string,
     *     ssh_password: string,
     *     ssh_private_key: string,
     *     ssh_passphrase: string
     * }  $sshConfig
     * @return array{ok: bool, exit_code: int|null, stdout: string, stderr: string, error: string|null}
     */
    public function execute(array $sshConfig, string $command, int $timeout = 15): array
    {
        $host = trim((string) ($sshConfig['ssh_host'] ?? ''));
        $port = max(1, min(65535, (int) ($sshConfig['ssh_port'] ?? 22)));
        $username = trim((string) ($sshConfig['ssh_username'] ?? ''));
        $authType = ($sshConfig['ssh_auth_type'] ?? 'password') === 'key' ? 'key' : 'password';

        if ($host === '' || $username === '') {
            return [
                'ok' => false,
                'exit_code' => null,
                'stdout' => '',
                'stderr' => '',
                'error' => 'Host dan username SSH belum dikonfigurasi.',
            ];
        }

        try {
            $ssh = new SSH2($host, $port, max(5, min(60, $timeout)));
            $ssh->setTimeout(max(5, min(60, $timeout)));
            $ssh->enableQuietMode();

            if ($authType === 'key') {
                $privateKey = (string) ($sshConfig['ssh_private_key'] ?? '');
                if ($privateKey === '') {
                    return [
                        'ok' => false,
                        'exit_code' => null,
                        'stdout' => '',
                        'stderr' => '',
                        'error' => 'Private Key SSH belum diisi.',
                    ];
                }

                $passphrase = (string) ($sshConfig['ssh_passphrase'] ?? '');
                $loadedKey = $passphrase !== ''
                    ? PublicKeyLoader::load($privateKey, $passphrase)
                    : PublicKeyLoader::load($privateKey);

                $authenticated = $ssh->login($username, $loadedKey);
            } else {
                $password = (string) ($sshConfig['ssh_password'] ?? '');
                if ($password === '') {
                    return [
                        'ok' => false,
                        'exit_code' => null,
                        'stdout' => '',
                        'stderr' => '',
                        'error' => 'Password SSH belum diisi.',
                    ];
                }

                $authenticated = $ssh->login($username, $password);
            }

            if (! $authenticated) {
                return [
                    'ok' => false,
                    'exit_code' => null,
                    'stdout' => '',
                    'stderr' => '',
                    'error' => 'Autentikasi SSH gagal. Periksa username, password, atau private key.',
                ];
            }

            $stdout = (string) $ssh->exec($command);
            $stderr = trim((string) $ssh->getStdError());
            $exitCode = $ssh->getExitStatus();
            $exitCode = is_int($exitCode) ? $exitCode : null;

            return [
                'ok' => $exitCode === null || $exitCode === 0,
                'exit_code' => $exitCode,
                'stdout' => $stdout,
                'stderr' => $stderr,
                'error' => ($exitCode !== null && $exitCode !== 0)
                    ? ($stderr !== '' ? $stderr : 'Perintah SSH selesai dengan kode keluar '.$exitCode.'.')
                    : null,
            ];
        } catch (Throwable $e) {
            Log::warning('Gagal menjalankan perintah SSH untuk INLISLite.', [
                'host' => $host,
                'port' => $port,
                'exception' => $e::class,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'exit_code' => null,
                'stdout' => '',
                'stderr' => '',
                'error' => 'Tidak dapat terhubung ke server SSH. Periksa koneksi jaringan, host, dan kredensial pada file .env server.',
            ];
        }
    }
}
