<?php

namespace App\Tenancy;

use App\SuperAdmin;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class PlatformMfa
{
    public function newSecret()
    {
        return (new Google2FA)->generateSecretKey(32);
    }

    public function verify(SuperAdmin $admin, $code, $enrollmentSecret = null)
    {
        return DB::connection(config('tenancy.central_connection'))->transaction(function () use ($admin, $code, $enrollmentSecret) {
            $locked = SuperAdmin::where('id', $admin->id)->lockForUpdate()->firstOrFail();
            if (!$locked->platform_enabled || $locked->security_version !== $admin->security_version) { return false; }
            if ($enrollmentSecret && $locked->mfa_confirmed_at) { return false; }
            if (!$enrollmentSecret && !$locked->mfa_confirmed_at) { return false; }
            $secret = $enrollmentSecret ?: Crypt::decryptString($locked->mfa_secret);
            if (preg_match('/^[0-9]{6}$/D', $code)) {
                $counter = (new Google2FA)->verifyKeyNewer($secret, $code, ($locked->mfa_last_counter ?? 0), 1);
                if ($counter === false) { return false; }
                $values = ['mfa_last_counter' => $counter];
                if ($enrollmentSecret) {
                    $values['mfa_secret'] = Crypt::encryptString($secret);
                    $values['mfa_confirmed_at'] = now();
                }
                $locked->forceFill($values)->save();
                return true;
            }
            if ($enrollmentSecret) { return false; }
            $normalized = strtolower(str_replace('-', '', trim($code)));
            if (!preg_match('/^[a-f0-9]{20}$/D', $normalized)) { return false; }
            $hashes = json_decode($locked->mfa_recovery_hashes ?: '[]', true);
            foreach ($hashes as $index => $hash) {
                if (Hash::check($normalized, $hash)) {
                    unset($hashes[$index]);
                    $locked->forceFill(['mfa_recovery_hashes' => json_encode(array_values($hashes))])->save();
                    return true;
                }
            }
            return false;
        });
    }

    public function generateRecoveryCodes(SuperAdmin $admin)
    {
        $codes = []; $hashes = [];
        for ($i = 0; $i < 8; $i++) {
            $raw = bin2hex(random_bytes(10));
            $codes[] = implode('-', str_split($raw, 5));
            $hashes[] = Hash::make($raw);
        }
        $admin->forceFill(['mfa_recovery_hashes' => json_encode($hashes)])->save();
        return $codes;
    }

    public static function verified($session, SuperAdmin $admin)
    {
        return $admin->mfa_confirmed_at && $session->get('saas.mfa_id') === $admin->id
            && $session->get('saas.mfa_version') === $admin->security_version;
    }

    /** Issuer shown by authenticator apps; also printed on the enrollment page. */
    const ISSUER = 'CGBOD';

    /**
     * Standard otpauth:// URI for the pending enrollment secret. Built from the same Google2FA
     * settings (algorithm, digits, period) that verify() uses, so a scanned account matches.
     */
    public function provisioningUri($account, $secret)
    {
        $totp = new Google2FA;
        return 'otpauth://totp/' . rawurlencode(self::ISSUER) . ':' . rawurlencode($account)
            . '?secret=' . rawurlencode($secret)
            . '&issuer=' . rawurlencode(self::ISSUER)
            . '&algorithm=' . strtoupper($totp->getAlgorithm())
            . '&digits=' . $totp->getOneTimePasswordLength()
            . '&period=' . $totp->getKeyRegeneration();
    }

    /** Inline SVG QR code of the provisioning URI, generated on this server (no external service). */
    public function enrollmentQrSvg($account, $secret)
    {
        $result = \Endroid\QrCode\Builder\Builder::create()
            ->writer(new \Endroid\QrCode\Writer\SvgWriter())
            ->writerOptions([
                \Endroid\QrCode\Writer\SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
                \Endroid\QrCode\Writer\SvgWriter::WRITER_OPTION_BLOCK_ID => 'saas-mfa-qr-block',
            ])
            ->data($this->provisioningUri($account, $secret))
            ->encoding(new \Endroid\QrCode\Encoding\Encoding('UTF-8'))
            ->errorCorrectionLevel(new \Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelMedium())
            ->size(220)
            ->margin(10)
            ->build();
        $svg = $result->getString();
        // Label the graphic for assistive tech without exposing the secret.
        return preg_replace('/<svg\b/', '<svg role="img" aria-label="QR code for authenticator setup" focusable="false"', $svg, 1);
    }
}
