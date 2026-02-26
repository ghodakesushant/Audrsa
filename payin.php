<?php

// ============================
// CONFIGURATION
// ============================
$apiUrl = "https://pay.flashpay.fit/api/pay/unifiedOrder";

$privateKeyPem = "-----BEGIN RSA PRIVATE KEY-----
MIICXQIBAAKBgQC954SAFXMuYnojgod0xzngnPt2jFiUQgWQKmVgZpGdRvx6Oa0S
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
lXweaK12K7dXemwLzePzdiuyll1fCzx1P+LqsSfpbqJG
-----END RSA PRIVATE KEY-----";

// ============================
// REQUEST PARAMETERS
// ============================
$params = [
    "mchNo"       => "M1770025402",
    "appId"       => "698071bbe4b028f7455fd4bd",
    "mchOrderNo"  => "YD" . round(microtime(true) * 1000),
    "wayCode"     => "NAPS_LINK",
    "amount"      => 353,
    "currency"    => "643",
    "clientIp"    => "192.166.1.132",
    "subject"     => "16789896544",
    "body"        => "张三",
    "notifyUrl"   => "https://your-site.com/api/pay/notify/napspay",
    "returnUrl"   => "",
    "expiredTime" => 3600,
    "channelExtra"=> "{\"payment_type\":\"1\",\"name\":\"123\",\"email\":\"12312@gmail.com\"}",
    "extParam"    => "",
    "reqTime"     => round(microtime(true) * 1000),
    "version"     => "1.0",
    "signType"    => "RSA"
];

// ============================
// CREATE SIGNATURE
// ============================

// 1️⃣ Remove sign if exists
unset($params['sign']);

// 2️⃣ Sort alphabetically
ksort($params);

// 3️⃣ Build signing string
$signString = "";
foreach ($params as $key => $value) {
    if ($value !== "" && !is_null($value)) {
        $signString .= $key . "=" . $value . "&";
    }
}
$signString = rtrim($signString, "&");

// DEBUG (optional)
echo "<pre>Sign String:\n" . $signString . "</pre>";

// 4️⃣ Load private key
$privateKey = openssl_pkey_get_private($privateKeyPem);

if (!$privateKey) {
    die("❌ Invalid Private Key");
}

// 5️⃣ Sign using SHA256
openssl_sign($signString, $signature, $privateKey, OPENSSL_ALGO_SHA256);

// 6️⃣ Encode signature
$signValue = base64_encode($signature);

// 7️⃣ Add signature to request
$params['sign'] = $signValue;

// Free memory
openssl_free_key($privateKey);

// ============================
// SEND API REQUEST (JSON)
// ============================
$ch = curl_init($apiUrl);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode($params)
]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo "❌ Curl Error: " . curl_error($ch);
} else {
    echo "<pre>Response:\n" . $response . "</pre>";
}

curl_close($ch);

?>