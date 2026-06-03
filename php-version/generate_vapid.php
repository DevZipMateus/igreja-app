<?php
// Execute via terminal: php generate_vapid.php
// Cole os valores gerados no seu config.php

if (!function_exists('openssl_pkey_new')) {
    die("openssl não disponível.\n");
}

$key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
$details = openssl_pkey_get_details($key);

// Public key: uncompressed EC point (04 || x || y) → base64url
$x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
$y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
$pub_raw = "\x04" . $x . $y;
$pub_b64 = rtrim(strtr(base64_encode($pub_raw), '+/', '-_'), '=');

// Private key: PEM → base64
openssl_pkey_export($key, $pem);
$priv_b64 = base64_encode($pem);

echo "VAPID_PUBLIC_KEY:  {$pub_b64}\n\n";
echo "VAPID_PRIVATE_PEM: {$priv_b64}\n\n";
echo "Cole esses valores no seu includes/config.php\n";
