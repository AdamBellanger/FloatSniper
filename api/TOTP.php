<?php
/**
 * Simple TOTP (Time-based One-Time Password) implementation
 * Compatible with Google Authenticator, Authy, etc.
 */
class TOTP {

    /**
     * Generate a random secret (Base32 encoded)
     */
    public static function generateSecret(int $length = 16): string {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, 31)];
        }
        return $secret;
    }

    /**
     * Generate TOTP code for a given secret and time
     */
    public static function getCode(string $secret, ?int $time = null, int $digits = 6, int $period = 30): string {
        if ($time === null) {
            $time = time();
        }

        $timeSlice = intdiv($time, $period);
        $binaryTime = pack('N*', 0) . pack('N*', $timeSlice);

        $secretKey = self::base32Decode($secret);
        $hash = hash_hmac('sha1', $binaryTime, $secretKey, true);

        $offset = ord($hash[19]) & 0x0F;
        $code = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        ) % pow(10, $digits);

        return str_pad((string)$code, $digits, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a TOTP code (allows 1 period window before/after)
     */
    public static function verify(string $secret, string $code, int $window = 1): bool {
        $time = time();
        for ($i = -$window; $i <= $window; $i++) {
            $checkTime = $time + ($i * 30);
            if (hash_equals(self::getCode($secret, $checkTime), $code)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Generate otpauth:// URI for QR code
     */
    public static function getUri(string $secret, string $label, string $issuer = 'FloatSniper'): string {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $label)
            . '?secret=' . $secret
            . '&issuer=' . rawurlencode($issuer)
            . '&digits=6'
            . '&period=30';
    }

    /**
     * Base32 decode
     */
    private static function base32Decode(string $input): string {
        $map = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $input = strtoupper(rtrim($input, '='));
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        for ($i = 0, $len = strlen($input); $i < $len; $i++) {
            $val = strpos($map, $input[$i]);
            if ($val === false) continue;
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
