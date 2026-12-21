<?php

namespace App\Notifications;

use App\Models\Device;
use App\Models\Gateway;
use App\Models\Tenant;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class DevicesSilent extends Notification
{
    /**
     * @param  Collection<int, Device>  $devices
     * @param  Collection<int, Gateway>  $gateways
     */
    public function __construct(private readonly Tenant $tenant, private readonly Collection $devices, private readonly Collection $gateways) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hours = config('beemon.silent_after_hours');
        $mail = (new MailMessage)
            ->subject("Beemon: zařízení bez signálu ({$this->tenant->name})")
            ->greeting('Dobrý den,')
            ->line("Tato zařízení v {$this->tenant->name} neposlala měření déle než {$hours} h:");

        foreach ($this->gateways as $gateway) {
            $mail->line("• brána {$gateway->name}");
        }

        foreach ($this->devices as $device) {
            $seen = $device->last_seen_at
                ? 'naposledy '.$device->last_seen_at->timezone(config('app.display_timezone', 'Europe/Prague'))->format('j. n. Y H:i')
                : 'dosud nic neposlala';
            $mail->line("• {$device->name} (úl {$device->hive?->name}, {$device->hive?->location?->name}): {$seen}");
        }

        return $mail
            ->line('Zkontroluj napájení, baterii a připojení zařízení. Až se zařízení ozve, upozornění se obnoví pro další výpadek.')
            ->action('Otevřít přehled', url('/dashboard'));
    }
}
