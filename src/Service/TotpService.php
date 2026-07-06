<?php

namespace App\Service;

/**
 * Implémentation autonome du TOTP (RFC 6238) — sans dépendance externe.
 * Compatible avec Google Authenticator, FreeOTP, Authy, etc.
 * Paramètres standard : SHA1, 6 chiffres, pas de 30 secondes.
 */
class TotpService
{
    private const DIGITS = 6;
    private const PERIOD = 30;
    private const ALGO = 'sha1';
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Génère un secret aléatoire encodé en Base32 (160 bits). */
    public function generateSecret(): string
    {
        $bytes = random_bytes(20);
        return $this->base32Encode($bytes);
    }

    /** URI otpauth:// à encoder dans un QR code pour l'application d'authentification. */
    public function getProvisioningUri(string $secret, string $accountName, string $issuer = 'Alice DPI'): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=%s&digits=%d&period=%d',
            rawurlencode($issuer),
            rawurlencode($accountName),
            $secret,
            rawurlencode($issuer),
            strtoupper(self::ALGO),
            self::DIGITS,
            self::PERIOD,
        );
    }

    /**
     * Vérifie un code saisi par l'utilisateur, avec une tolérance de +/- $window périodes
     * pour absorber le décalage d'horloge.
     */
    public function verify(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if ($code === null || !preg_match('/^\d{' . self::DIGITS . '}$/', $code)) {
            return false;
        }

        $timeSlice = (int) floor(time() / self::PERIOD);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->generateCode($secret, $timeSlice + $i), $code)) {
                return true;
            }
        }
        return false;
    }

    private function generateCode(string $secret, int $timeSlice): string
    {
        $key = $this->base32Decode($secret);
        $binaryTime = pack('N*', 0) . pack('N*', $timeSlice); // 64-bit big-endian
        $hash = hash_hmac(self::ALGO, $binaryTime, $key, true);

        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        $otp = $truncated % (10 ** self::DIGITS);
        return str_pad((string) $otp, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $data): string
    {
        if ($data === '') {
            return '';
        }
        $binary = '';
        foreach (str_split($data) as $char) {
            $binary .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $result = '';
        foreach (str_split($binary, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $result .= self::BASE32_ALPHABET[bindec($chunk)];
        }
        return $result;
    }

    private function base32Decode(string $b32): string
    {
        $b32 = strtoupper(rtrim($b32, '='));
        if ($b32 === '') {
            return '';
        }
        $binary = '';
        foreach (str_split($b32) as $char) {
            $pos = strpos(self::BASE32_ALPHABET, $char);
            if ($pos === false) {
                continue;
            }
            $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $result = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $result .= chr(bindec($byte));
            }
        }
        return $result;
    }
}
