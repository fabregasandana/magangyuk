<?php

namespace App\Console\Commands;

use App\Models\Pengaturan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('api:key {--hapus : Hapus API key yang tersimpan (cabut akses semua tim)}')]
#[Description('Terbitkan API key baru untuk integrasi tim lain (API v1). Key lama otomatis hangus.')]
class ApiKeyPeserta extends Command
{
    /**
     * Terbitkan (atau cabut) API key integrasi.
     *
     * Token dicetak SEKALI di sini — yang tersimpan di database hanya hash
     * SHA-256-nya (kunci `api_key_peserta`), jadi berbagi token ke tim lain
     * hanya bisa dilakukan tepat setelah perintah ini dijalankan.
     */
    public function handle(): int
    {
        if ($this->option('hapus')) {
            Pengaturan::simpan('api_key_peserta', '');

            $this->components->info('API key dihapus. Semua token terdaftar tidak berlaku lagi.');

            return self::SUCCESS;
        }

        $token = Str::random(48);
        Pengaturan::simpan('api_key_peserta', hash('sha256', $token));

        $this->components->info('API key baru diterbitkan. Token lama tidak berlaku lagi.');
        $this->line('');
        $this->line('Token (berbagi sekali, jangan simpan di repo):');
        $this->line($token);
        $this->line('');
        $this->line('Tim lain memakainya dengan header: Authorization: Bearer <token>');

        return self::SUCCESS;
    }
}
