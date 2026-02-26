<?php

$merchantPrivateKey="MIICXQIBAAKBgQC954SAFXMuYnojgod0xzngnPt2jFiUQgWQKmVgZpGdRvx6Oa0S
aN/7pdOpPeLb8opTCzto5e87cIRBXjMYJxmV6T8b+DKGuRjnlsdSpR4FMiijrG9H
dtvTcO+67sXwGUVdvlUm0I1tRCFboNIVZ9JxzNM/2PLiFwT6arYdZaU3lwIDAQAB
AoGAKt74N54gCYmrvxZ5k/Bh7YYi8qlOWfHppZkcl72wA8yBtOoOW0iXwAy4ks1o
yHShq4uulsjJ0CZfhQ5KBJrXGG/8FG3Yl6nF2x4YOtiIZ6uI7eAsUwQHAW9Gtdyy
OLHrzSePXRm/iuevVvoqZekK1Vx98S6vuL+Rpd0mnadeNAECQQDp/gARIxkpqdox
6zIhLnGgSJELxn99OYKqsfTcIjwGaIY2SqLmfQvD05F7oo4zLa+1oCLlIKecX5qA
vFkQDzGXAkEAz8P7mVEeg2G/g22zCuDzp7xwQMvizmSjnfCU/nrYC2ENzhweU1wa
/KhGC1h3UFDUuHFBGukhWZKlKiULpA7qAQJBANbSoy0YlBl0HyaFT9i20wrclI3D
B3joO9aK2srfg0w+2jkt/LCvTQXUT1S6wOKrpw2Qn3jMqhUekLJwOTRNPrECQQCY
jaXbEIYgIBDYNx9E+KHP4vxlh490zs6YtMMiDB9AU7YoRds6iCHErOYphH6vOXrI
J1iPouh69cNSq7rdbpoBAkA91YWoT08rMUMgX6jcnpbwpn1U3TxIWVdPA4k0lLeJ
lXweaK12K7dXemwLzePzdiuyll1fCzx1P+LqsSfpbqJG";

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


function createSignature(array $params, string $base64PrivateKey): string
{
    // Remove empty values
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');

    // Sort by ASCII (lexicographical order)
    ksort($params);

    // Build signing string
    $signString = [];
    foreach ($params as $key => $value) {
        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $signString[] = $key . "=" . $value;
    }

    $data = implode("&", $signString);

    // Load private key
    $privateKey = openssl_pkey_get_private(base64_decode($base64PrivateKey));

    if (!$privateKey) {
        throw new Exception("Invalid Private Key");
    }

    // Sign using SHA256withRSA
    openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);

    return base64_encode($signature);
}



$sign = createSignature($params, $merchantPrivateKey);





echo $sign;