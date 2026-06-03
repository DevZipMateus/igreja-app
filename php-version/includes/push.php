<?php
// Web Push sender — RFC 8291 (aes128gcm) + RFC 8292 (VAPID/ES256)
// Requires PHP 8.1+ (openssl_pkey_derive) and ext-openssl, ext-curl

function _push_b64u_enc(string $d): string {
    return rtrim(strtr(base64_encode($d), '+/', '-_'), '=');
}
function _push_b64u_dec(string $d): string {
    $pad = strlen($d) % 4;
    if ($pad) $d .= str_repeat('=', 4 - $pad);
    return base64_decode(strtr($d, '-_', '+/'));
}

// HKDF-Expand single block: HMAC(key=prk, data=info||0x01)
function _push_hkdf_expand1(string $prk, string $info, int $len): string {
    return substr(hash_hmac('sha256', $info . "\x01", $prk, true), 0, $len);
}

// Convert raw 65-byte uncompressed EC point → OpenSSL public key resource
function _push_ec_pub_from_bytes(string $bytes): mixed {
    // SubjectPublicKeyInfo DER for prime256v1
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $bytes;
    $pem = "-----BEGIN PUBLIC KEY-----\n"
         . chunk_split(base64_encode($der), 64, "\n")
         . "-----END PUBLIC KEY-----\n";
    $res = openssl_pkey_get_public($pem);
    if (!$res) throw new RuntimeException('Falha ao carregar chave pública EC: ' . openssl_error_string());
    return $res;
}

// Convert DER-encoded ECDSA signature → raw 64-byte r||s
function _push_ecdsa_raw(string $der): string {
    $p = 2;
    if (ord($der[1]) === 0x81) $p = 3; // long-form length
    $p++; // INTEGER tag r
    $rl = ord($der[$p++]);
    $r  = substr($der, $p, $rl); $p += $rl;
    $p++; // INTEGER tag s
    $sl = ord($der[$p++]);
    $s  = substr($der, $p, $sl);
    $r  = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
    $s  = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    return substr($r, -32) . substr($s, -32);
}

// Build VAPID JWT for the given push endpoint
function _push_vapid_jwt(string $endpoint): string {
    $u   = parse_url($endpoint);
    $aud = $u['scheme'] . '://' . $u['host'];
    $hdr = _push_b64u_enc(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $pay = _push_b64u_enc(json_encode(['aud' => $aud, 'exp' => time() + 43200, 'sub' => VAPID_SUBJECT]));
    $data = $hdr . '.' . $pay;
    $key  = openssl_pkey_get_private(VAPID_PRIVATE_PEM);
    if (!$key) throw new RuntimeException('VAPID private key inválida');
    openssl_sign($data, $der_sig, $key, OPENSSL_ALGO_SHA256);
    return $data . '.' . _push_b64u_enc(_push_ecdsa_raw($der_sig));
}

// Encrypt payload per RFC 8291 (aes128gcm content encoding)
function _push_encrypt(string $plaintext, string $p256dh, string $auth): string {
    if (!function_exists('openssl_pkey_derive')) {
        throw new RuntimeException('openssl_pkey_derive() requer PHP 8.1+');
    }

    $ua_pub      = _push_b64u_dec($p256dh);  // 65 bytes
    $auth_secret = _push_b64u_dec($auth);     // 16 bytes

    // Ephemeral sender key pair
    $as_key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$as_key) throw new RuntimeException('Falha ao gerar chave efêmera');
    $as_det = openssl_pkey_get_details($as_key);
    $as_pub = "\x04"
            . str_pad($as_det['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            . str_pad($as_det['ec']['y'], 32, "\x00", STR_PAD_LEFT);

    // ECDH shared secret
    $ua_key_res  = _push_ec_pub_from_bytes($ua_pub);
    $ecdh_secret = openssl_pkey_derive($ua_key_res, $as_key);
    if (!$ecdh_secret) throw new RuntimeException('ECDH falhou');

    // RFC 8291 §3.3 key derivation
    $prk_key  = hash_hmac('sha256', $ecdh_secret, $auth_secret, true);            // Extract(auth, ecdh)
    $key_info = "WebPush: info\x00" . $ua_pub . $as_pub;
    $ikm      = _push_hkdf_expand1($prk_key, $key_info, 32);                      // Expand → ikm
    $salt     = random_bytes(16);
    $prk      = hash_hmac('sha256', $ikm, $salt, true);                            // Extract(salt, ikm)
    $cek      = _push_hkdf_expand1($prk, "Content-Encoding: aes128gcm\x00", 16);  // CEK 16 bytes
    $nonce    = _push_hkdf_expand1($prk, "Content-Encoding: nonce\x00", 12);      // Nonce 12 bytes

    // AES-128-GCM encrypt
    $tag = '';
    $ct  = openssl_encrypt($plaintext . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
    if ($ct === false) throw new RuntimeException('AES-GCM falhou');

    // RFC 8291 §2 header: salt(16) + rs(4) + idlen(1) + keyid(65)
    return $salt . pack('N', 4096) . chr(strlen($as_pub)) . $as_pub . $ct . $tag;
}

/**
 * Send a Web Push notification to one subscription.
 * Returns true on success, false on failure (expired subs are auto-deleted).
 */
function push_send(array $sub, string $title, string $body, array $opts = []): bool {
    try {
        $payload   = json_encode([
            'title' => $title,
            'body'  => $body,
            'icon'  => $opts['icon']  ?? '/api/pwa-icon.php?size=192',
            'badge' => $opts['badge'] ?? '/api/pwa-icon.php?size=72',
            'url'   => $opts['url']   ?? '/',
            'tag'   => $opts['tag']   ?? 'push-' . time(),
        ]);
        $encrypted = _push_encrypt($payload, $sub['p256dh'], $sub['auth']);
        $jwt       = _push_vapid_jwt($sub['endpoint']);

        $ch = curl_init($sub['endpoint']);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $encrypted,
            CURLOPT_HTTPHEADER     => [
                'Authorization: vapid t=' . $jwt . ', k=' . VAPID_PUBLIC_KEY,
                'Content-Encoding: aes128gcm',
                'Content-Type: application/octet-stream',
                'Content-Length: ' . strlen($encrypted),
                'TTL: 86400',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (in_array($code, [404, 410], true)) {
            // Subscription expired — clean up
            db_execute('DELETE FROM push_subscriptions WHERE endpoint = ?', [$sub['endpoint']]);
        }
        return $code === 201 || $code === 200;
    } catch (\Throwable $e) {
        error_log('[push_send] ' . $e->getMessage());
        return false;
    }
}

/**
 * Send a notification to all subscribers of a ministry (optionally filtered by type).
 * $type = 'events' | 'schedules' | 'all'
 */
function push_send_to_ministry(int $ministerio_id, string $title, string $body, array $opts = [], string $type = 'all'): int {
    $col  = $type === 'schedules' ? 'notify_schedules' : ($type === 'events' ? 'notify_events' : ($type === 'general' ? 'notify_general' : null));
    $sql  = 'SELECT ps.* FROM push_subscriptions ps
             JOIN user_ministry_notify umn ON umn.user_id = ps.user_id
             WHERE umn.ministerio_id = ?';
    if ($col) $sql .= " AND umn.{$col} = 1";

    $subs  = db_query($sql, [$ministerio_id]);
    $count = 0;
    foreach ($subs as $sub) {
        if (push_send($sub, $title, $body, $opts)) $count++;
    }
    return $count;
}
