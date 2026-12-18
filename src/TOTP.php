<?php

declare(strict_types=1);

class TOTP
{
    private const TIME_STEP = 30;
    private const DIGITS = 6;

    public static function generateSecret(int $length = 32): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $secret;
    }

    public static function getQRCodeURL(string $secret, string $accountName, string $issuer = 'Asset Management System'): string
    {
        $encodedSecret = urlencode($secret);
        $encodedAccountName = urlencode($accountName);
        $encodedIssuer = urlencode($issuer);

        return sprintf(
            'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=%s',
            urlencode(sprintf(
                'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
                $encodedIssuer,
                $encodedAccountName,
                $encodedSecret,
                $encodedIssuer,
                self::DIGITS,
                self::TIME_STEP
            ))
        );
    }

    public static function verify(string $secret, string $code, int $discrepancy = 1): bool
    {
        $code = (string) intval($code);
        if (strlen($code) !== self::DIGITS) {
            return false;
        }

        $now = (int) (time() / self::TIME_STEP);

        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            $timeCounter = $now + $i;
            if (self::getCode($secret, $timeCounter) === $code) {
                return true;
            }
        }

        return false;
    }

    private static function getCode(string $secret, int $timeCounter): string
    {
        $secretKey = self::base32Decode($secret);
        $message = pack('N*', 0) . pack('N*', $timeCounter);
        $hash = hash_hmac('SHA1', $message, $secretKey, true);
        $offset = ord($hash[19]) & 0x0f;
        $hashPart = substr($hash, $offset, 4);
        $value = unpack('N', $hashPart)[1];
        $value = $value & 0x7fffffff;
        $code = $value % (10 ** self::DIGITS);

        return str_pad((string) $code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $input): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $output = '';
        $v = 0;
        $vbits = 0;

        foreach (str_split(strtoupper($input)) as $c) {
            $p = strpos($alphabet, $c);
            if ($p === false) {
                continue;
            }
            $v = ($v << 5) | $p;
            $vbits += 5;
            while ($vbits >= 8) {
                $vbits -= 8;
                $output .= chr(($v >> $vbits) & 255);
            }
        }

        return $output;
    }
}
