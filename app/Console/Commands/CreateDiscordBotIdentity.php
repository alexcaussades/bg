<?php

namespace App\Console\Commands;

use App\Models\BotApiClient;
use App\Models\BotApiKey;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class CreateDiscordBotIdentity extends Command
{
    protected $signature = 'security:create-discord-bot-identity
        {--name=Discord Bot : Nom du client API}
        {--email=discord-bot@regbio.local : Email technique}
        {--identifier=discord-bot-primary : Identifiant unique du bot}';

    protected $description = 'Crée une identité technique sécurisée pour le bot Discord';

    public function handle(): int
    {
        $name = trim($this->option('name'));
        $email = strtolower(trim($this->option('email')));
        $identifier = trim($this->option('identifier'));

        // Validation des paramètres
        if (
            $name === '' ||
            strlen($name) > 255 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 255 ||
            !preg_match('/\A[a-zA-Z0-9._-]{3,100}\z/', $identifier)
        ) {
            $this->components->error('Paramètres invalides.');
            return self::FAILURE;
        }

        // Vérification des doublons
        if (BotApiClient::where('client_identifier', $identifier)->exists()) {
            $this->components->error('Cet identifiant API existe déjà.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->components->error('Cette adresse email existe déjà.');
            return self::FAILURE;
        }

        if (empty(config('app.key'))) {
            $this->components->error('APP_KEY est absent. Création annulée.');
            return self::FAILURE;
        }

        $this->components->info('Création de l’identité technique Discord...');

        try {
            // Toutes les créations sont atomiques.
            // Aucun secret n'est affiché avant le commit.
            $credentials = DB::transaction(function () use (
                $name,
                $email,
                $identifier
            ) {
                $password = bin2hex(random_bytes(32));
                $hmacSecret = bin2hex(random_bytes(32));

                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                ]);

                $client = BotApiClient::create([
                    'user_id' => $user->id,
                    'name' => $name,
                    'client_identifier' => $identifier,
                    'status' => 'active',
                ]);

                $keyId = (string) Str::uuid();

                // Le cast encrypted de BotApiKey chiffre
                // automatiquement le secret avant stockage.
                BotApiKey::create([
                    'bot_api_client_id' => $client->id,
                    'key_id' => $keyId,
                    'encrypted_secret' => $hmacSecret,
                    'status' => 'active',
                    'activated_at' => now(),
                ]);

                // Le token Sanctum est limité aux deux capacités.
                $token = $user->createToken(
                    'discord-bot',
                    ['discord-sync', 'discord-read']
                );

                return [
                    'client_id' => $client->id,
                    'identifier' => $identifier,
                    'key_id' => $keyId,
                    'bearer_token' => $token->plainTextToken,
                    'hmac_secret' => $hmacSecret,
                ];
            });

            // Affichage uniquement après validation de la transaction.
            $this->newLine();
            $this->components->success('Identité Discord créée.');
            $this->line('Client ID : ' . $credentials['client_id']);
            $this->line('Identifiant : ' . $credentials['identifier']);
            $this->line('Key ID : ' . $credentials['key_id']);

            $this->newLine();
            $this->warn('SECRETS À CONSERVER IMMÉDIATEMENT');
            $this->line('Bearer Token : ' . $credentials['bearer_token']);
            $this->line('HMAC Secret : ' . $credentials['hmac_secret']);

            $this->newLine();
            $this->components->warn(
                'Ces secrets ne seront plus affichés par cette commande.'
            );

            $this->line(
                'Permissions Sanctum : discord-sync, discord-read'
            );

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);

            $this->components->error(
                'Échec de création. La transaction a été annulée.'
            );

            return self::FAILURE;
        }
    }
}
