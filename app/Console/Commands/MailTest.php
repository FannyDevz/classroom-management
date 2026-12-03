<?php

namespace App\Console\Commands;

use App\Mail\TestMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class MailTest extends Command
{
    protected $signature = 'mail:tes {email : Alamat tujuan}';

    protected $description = 'Kirim email percobaan untuk mengecek konfigurasi SMTP';

    public function handle(): int
    {
        $this->line('Mailer: '.config('mail.default').' · '.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port'));
        try {
            Mail::to($this->argument('email'))->send(new TestMail);
        } catch (\Throwable $e) {
            $this->error(__('Gagal mengirim: :error', ['error' => $e->getMessage()]));

            return self::FAILURE;
        }
        $this->info(__('Terkirim ke :email.', ['email' => $this->argument('email')]));

        return self::SUCCESS;
    }
}
