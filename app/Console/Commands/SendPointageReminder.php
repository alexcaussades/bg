<?php

namespace App\Console\Commands;

use App\Models\PointagePushSubscription;
use Illuminate\Console\Command;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class SendPointageReminder extends Command
{
    protected $signature = 'pointage:send-reminders';
    protected $description = 'Envoie le rappel de fin de journée aux appareils inscrits';

    public function handle(): int
    {
        $publicKey = config('pointage_push.public_key');
        $privateKey = config('pointage_push.private_key');

        if (! $publicKey || ! $privateKey) {
            $this->error('Clés VAPID absentes. Configurez POINTAGE_VAPID_PUBLIC_KEY et POINTAGE_VAPID_PRIVATE_KEY.');
            return self::FAILURE;
        }

        $subscriptions = PointagePushSubscription::query()->get();
        if ($subscriptions->isEmpty()) {
            $this->info('Aucun appareil inscrit aux notifications.');
            return self::SUCCESS;
        }

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => config('pointage_push.subject'),
                    'publicKey' => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ]);

            $payload = json_encode([
                'title' => 'RegBio – Fin de journée de travail',
                'body' => 'Pense à enregistrer ton heure de départ.',
                'url' => url('/pointage'),
                'tag' => 'regbio-pointage-fin-journee',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            foreach ($subscriptions as $subscription) {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $subscription->endpoint,
                        'keys' => [
                            'p256dh' => $subscription->public_key,
                            'auth' => $subscription->auth_token,
                        ],
                        'contentEncoding' => $subscription->content_encoding,
                    ]),
                    $payload
                );
            }

            $sent = 0;
            $expired = 0;
            foreach ($webPush->flush() as $report) {
                $endpoint = $report->getEndpoint();
                $record = $subscriptions->firstWhere('endpoint', $endpoint);
                if (! $record) {
                    continue;
                }

                if ($report->isSuccess()) {
                    $record->forceFill(['last_sent_at' => now(config('pointage.timezone', 'Europe/Paris'))])->save();
                    $sent++;
                } elseif ($report->isSubscriptionExpired()) {
                    $record->delete();
                    $expired++;
                } else {
                    $this->warn('Échec pour un appareil : '.$report->getReason());
                }
            }

            $this->info("Notifications envoyées : {$sent}. Abonnements expirés supprimés : {$expired}.");
            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Erreur lors de l’envoi : '.$exception->getMessage());
            return self::FAILURE;
        }
    }
}
