<?php

namespace App\Notifications;

use App\Models\Tenant;
use App\Models\WeightAlert;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class WeightDropDetected extends Notification
{
    /** @param  Collection<int, WeightAlert>  $alerts */
    public function __construct(private readonly Tenant $tenant, private readonly Collection $alerts) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $kg = fn (int $g) => number_format($g / 1000, 2, ',', ' ');

        $mail = (new MailMessage)
            ->subject("Beemon: prudký úbytek váhy ({$this->tenant->name})")
            ->greeting('Dobrý den,')
            ->line('U těchto úlů klesla váha o víc než obvykle:');

        foreach ($this->alerts as $alert) {
            $when = $alert->detected_at->timezone(config('app.display_timezone', 'Europe/Prague'))->format('j. n. H:i');
            $mail->line("• {$alert->hive->name} ({$alert->hive->location?->name}): −{$kg($alert->drop_g)} kg, z {$kg($alert->before_g)} na {$kg($alert->after_g)} kg, {$when}");
        }

        return $mail
            ->line('Může jít o rojení, krádež, převrácený úl, nebo o sundané nástavky. Pokud jsi právě točil med, zapiš ho a další upozornění se na ten den potlačí.')
            ->action('Otevřít přehled', url('/dashboard'));
    }
}
