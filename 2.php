<?php

// ✅ Private key WITHOUT headers (as gateway instructs)
$rawPrivateKey = "MIICXQIBAAKBgQC954SAFXMuYnojgod0xzngnPt2jFiUQgWQKmVgZpGdRvx6Oa0SaN/7pdOpPeLb8opTCzto5e87cIRBXjMYJxmV6T8b+DKGuRjnlsdSpR4FMiijrG9HdtvTcO+67sXwGUVdvlUm0I1tRCFboNIVZ9JxzNM/2PLiFwT6arYdZaU3lwIDAQABAoGAKt74N54gCYmrvxZ5k/Bh7YYi8qlOWfHppZkcl72wA8yBtOoOW0iXwAy4ks1oyHShq4uulsjJ0CZfhQ5KBJrXGG/8FG3Yl6nF2x4YOtiIZ6uI7eAsUwQHAW9GtdyyOLHrzSePXRm/iuevVvoqZekK1Vx98S6vuL+Rpd0mnadeNAECQQDp/gARIxkpqdox6zIhLnGgSJELxn99OYKqsfTcIjwGaIY2SqLmfQvD05F7oo4zLa+1oCLlIKecX5qAvFkQDzGXAkEAz8P7mVEeg2G/g22zCuDzp7xwQMvizmSjnfCU/nrYC2ENzhweU1wa/KhGC1h3UFDUuHFBGukhWZKlKiULpA7qAQJBANbSoy0YlBl0HyaFT9i20wrclI3DB3joO9aK2srfg0w+2jkt/LCvTQXUT1S6wOKrpw2Qn3jMqhUekLJwOTRNPrECQQCYjaXbEIYgIBDYNx9E+KHP4vxlh490zs6YtMMiDB9AU7YoRds6iCHErOYphH6vOXrIJ1iPouh69cNSq7rdbpoBAkA91YWoT08rMUMgX6jcnpbwpn1U3TxIWVdPA4k0lLeJlXweaK12K7dXemwLzePzdiuyll1fCzx1P+LqsSfpbqJG";

// ✅ Convert to PEM before use
$privateKeyPem = formatPemKey($rawPrivateKey, 'RSA PRIVATE');

$params = [
    "amount" => 353,
    "mchOrderNo" => "YD1756809332973",
    "subject" => "16789896544",
    "wayCode" => "NAPS_LINK",
    "reqTime" => "1756809333043",
    "body" => "张三",
    "version" => "1.0",
    "channelExtra" => '{"payment_type":"1","name":"123","email":"12312@gmail.com"}',
    "appId" => "689ff3beabc9a1046e2f6c64",
    "clientIp" => "192.166.1.132",
    "notifyUrl" => "/api/pay/notify/napspay",
    "signType" => "RSA",
    "currency" => "643",
    "mchNo" => "M1755313086"
];

function formatPemKey(string $key, string $type): string
{
    $key = trim($key);
    $key = str_replace(["\r", "\n", " "], '', $key);

    $header = "-----BEGIN {$type} KEY-----\n";
    $footer = "\n-----END {$type} KEY-----";

    return $header . chunk_split($key, 64, "\n") . $footer;
}

function createSignature(array $params, string $privateKeyPem): string
{
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    ksort($params);

    $pairs = [];
    foreach ($params as $k => $v) {
        $pairs[] = $k . "=" . $v;
    }

    $data = implode("&", $pairs);

    $privateKey = openssl_pkey_get_private($privateKeyPem);

    if (!$privateKey) {
        while ($msg = openssl_error_string()) {
            echo $msg . PHP_EOL;
        }
        throw new Exception("Invalid Private Key");
    }

    openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);

    return base64_encode($signature);
}

try {
    $signature = createSignature($params, $privateKeyPem);
    echo "Signature:\n" . $signature;
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}