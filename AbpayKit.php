<?php

class AbpayKit
{
    const KEY_ALGORITHM = 'RSA';
    const KEY_SIZE = 2048;
    const SIGNATURE_ALGORITHM = OPENSSL_ALGO_SHA256;

    /* --------------------------------------------------
     * ✅ Generate RSA Key Pair
     * -------------------------------------------------- */
    public static function createRSAKeys(): array
    {
        $config = [
            "private_key_bits" => self::KEY_SIZE,
            "private_key_type" => OPENSSL_KEYTYPE_RSA,
        ];

        $res = openssl_pkey_new($config);

        openssl_pkey_export($res, $privateKey);

        $publicKeyDetails = openssl_pkey_get_details($res);
        $publicKey = $publicKeyDetails['key'];

        return [
            'privateKey' => base64_encode(self::pemToDer($privateKey)),
            'publicKey'  => base64_encode(self::pemToDer($publicKey)),
        ];
    }

    /* --------------------------------------------------
     * ✅ Sign Data
     * -------------------------------------------------- */
    public static function sign(array $params, string $base64PrivateKey): string
    {
        $data = self::mapToString($params);

        $privateKeyPem = self::derToPem(base64_decode($base64PrivateKey), 'PRIVATE KEY');

        $privateKey = openssl_pkey_get_private($privateKeyPem);
        if (!$privateKey) {
            throw new Exception("Invalid Private Key");
        }

        openssl_sign($data, $signature, $privateKey, self::SIGNATURE_ALGORITHM);

        return base64_encode($signature);
    }

    /* --------------------------------------------------
     * ✅ Verify Signature
     * -------------------------------------------------- */
    public static function verify(array $params, string $sign, string $base64PublicKey): bool
    {
        $data = self::mapToString($params);

        $publicKeyPem = self::derToPem(base64_decode($base64PublicKey), 'PUBLIC KEY');

        $publicKey = openssl_pkey_get_public($publicKeyPem);
        if (!$publicKey) {
            throw new Exception("Invalid Public Key");
        }

        return openssl_verify($data, base64_decode($sign), $publicKey, self::SIGNATURE_ALGORITHM) === 1;
    }

    /* --------------------------------------------------
     * ✅ Convert Map → Signing String
     * -------------------------------------------------- */
    private static function mapToString(array $map): string
    {
        $str = self::baseParseBeanToStr($map);

        if (!empty($str)) {
            return substr($str, 1, -1); // remove { }
        }

        return '';
    }

    private static function baseParseBeanToStr(array $map): string
    {
        ksort($map);

        $pairs = [];

        foreach ($map as $key => $value) {

            if ($value === null || $value === '') {
                continue;
            }

            if (is_bool($value) ||
                is_int($value) ||
                is_float($value) ||
                is_string($value)) {

                $pairs[] = "{$key}={$value}";
            }

            elseif (is_array($value)) {

                if (self::isAssoc($value)) {
                    $pairs[] = "{$key}=" . self::baseParseBeanToStr($value);
                } else {
                    $pairs[] = "{$key}=" . self::baseParseArrToStr($value);
                }
            }
        }

        return '{' . implode('&', $pairs) . '}';
    }

    private static function baseParseArrToStr(array $arr): string
    {
        $items = [];

        foreach ($arr as $value) {

            if (is_array($value)) {
                if (self::isAssoc($value)) {
                    $items[] = self::baseParseBeanToStr($value);
                } else {
                    $items[] = self::baseParseArrToStr($value);
                }
            } else {
                $items[] = $value;
            }
        }

        return '[' . implode(',', $items) . ']';
    }

    /* --------------------------------------------------
     * ✅ Utilities
     * -------------------------------------------------- */
    private static function isAssoc(array $arr): bool
    {
        return array_keys($arr) !== range(0, count($arr) - 1);
    }

    private static function pemToDer(string $pem): string
    {
        $pem = preg_replace('/-----BEGIN .*?-----/', '', $pem);
        $pem = preg_replace('/-----END .*?-----/', '', $pem);
        $pem = str_replace(["\r", "\n"], '', $pem);

        return base64_decode($pem);
    }

    private static function derToPem(string $der, string $type): string
    {
        return "-----BEGIN {$type}-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END {$type}-----";
    }
}

/* --------------------------------------------------
 * ✅ Example Usage
 * -------------------------------------------------- */

try {

    // Generate Keys
    $keys = AbpayKit::createRSAKeys();

    echo "Private Key (Base64 DER):\n" . $keys['privateKey'] . "\n\n";
    echo "Public Key (Base64 DER):\n" . $keys['publicKey'] . "\n\n";

    // Sample Params
    $params = [
        "amount" => 353,
        "mchOrderNo" => "YD1756809332973",
        "subject" => "16789896544"
    ];

    // Sign
    $signature = AbpayKit::sign($params, $keys['privateKey']);
    echo "Signature:\n" . $signature . "\n\n";

    // Verify
    $verify = AbpayKit::verify($params, $signature, $keys['publicKey']);
    echo "Verify Result: " . ($verify ? "VALID ✅" : "INVALID ❌");

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}