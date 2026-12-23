
<?php

$config = [
    'private_key_type' => OPENSSL_KEYTYPE_EC,
    'curve_name' => 'prime256v1',
];

$key = openssl_pkey_new($config);

if ($key === false) {
    echo "ECHEC\n";

    while ($error = openssl_error_string()) {
        echo $error . PHP_EOL;
    }

    exit(1);
}

echo "SUCCES : génération de clé EC P-256 fonctionnelle.\n";
