
<?php

function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

$key = openssl_pkey_new([
    'private_key_type' => OPENSSL_KEYTYPE_EC,
    'curve_name' => 'prime256v1',
]);

if ($key === false) {
    throw new RuntimeException('Échec génération VAPID');
}

$details = openssl_pkey_get_details($key);

if (
    empty($details['ec']['x']) ||
    empty($details['ec']['y']) ||
    empty($details['ec']['d'])
) {
    throw new RuntimeException('Clé EC invalide');
}

$publicKey = "\x04" . $details['ec']['x'] . $details['ec']['y'];
$privateKey = $details['ec']['d'];

$env = [
    'VAPID_PUBLIC_KEY=' . base64UrlEncode($publicKey),
    'VAPID_PRIVATE_KEY=' . base64UrlEncode($privateKey),
    'VAPID_SUBJECT=mailto:admin@regbio.fr',
];

file_put_contents(__DIR__ . '/.env.vapid', implode(PHP_EOL, $env) . PHP_EOL);

echo "Clés VAPID générées avec succès.\n";
echo "Fichier créé : .env.vapid\n";
echo "Ne partage jamais ce fichier.\n";
