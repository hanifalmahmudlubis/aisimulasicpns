<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Dikirim lewat antrean agar gangguan server email atau lamanya pengiriman tidak membocorkan
 * email mana yang terdaftar. Dienkripsi karena isinya memuat token atur ulang sandi.
 */
class QueuedResetPassword extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;
}
