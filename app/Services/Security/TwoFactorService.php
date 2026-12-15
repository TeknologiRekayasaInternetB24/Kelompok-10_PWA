<?php

namespace App\Services\Security;

use App\Models\User;

class TwoFactorService
{
    public function __construct(private readonly TotpService $totp) {}

    /**
     * Mulai proses aktivasi 2FA dengan membuat secret baru (belum terkonfirmasi).
     */
    public function mulai(User $user): string
    {
        $secret = $this->totp->generateSecret();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return $secret;
    }

    /**
     * Konfirmasi aktivasi dengan kode dari aplikasi autentikator.
     *
     * @return array<int, string>|null Kode pemulihan bila berhasil, null bila kode salah.
     */
    public function konfirmasi(User $user, string $code): ?array
    {
        $secret = (string) $user->two_factor_secret;

        if ($secret === '' || ! $this->totp->verify($secret, $code)) {
            return null;
        }

        $codes = $this->buatKodePemulihan();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $codes,
        ])->save();

        return $codes;
    }

    /**
     * Verifikasi kode 6 digit TOTP atau kode pemulihan sekali pakai.
     */
    public function verifikasi(User $user, string $code): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        $code = trim($code);

        if (preg_match('/^\d{6}$/', $code) === 1) {
            return $this->totp->verify((string) $user->two_factor_secret, $code);
        }

        return $this->pakaiKodePemulihan($user, $code);
    }

    /**
     * Matikan 2FA dan hapus seluruh rahasia terkait.
     */
    public function nonaktifkan(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    /**
     * Buat kode pemulihan baru dan simpan (terenkripsi lewat cast model).
     *
     * @return array<int, string>
     */
    public function buatUlangKodePemulihan(User $user): array
    {
        $codes = $this->buatKodePemulihan();

        $user->forceFill([
            'two_factor_recovery_codes' => $codes,
        ])->save();

        return $codes;
    }

    public function pakaiKodePemulihan(User $user, string $code): bool
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
        $codes = $user->recoveryCodes();
        $matched = null;

        foreach ($codes as $index => $stored) {
            if (hash_equals($this->normalisasiKode((string) $stored), $code)) {
                $matched = $index;
                break;
            }
        }

        if ($matched === null) {
            return false;
        }

        unset($codes[$matched]);

        $user->forceFill([
            'two_factor_recovery_codes' => array_values($codes),
        ])->save();

        return true;
    }

    public function otpauthUri(User $user, string $secret): string
    {
        return $this->totp->otpauthUri(
            $secret,
            (string) $user->email,
            (string) config('catat_bebek.usaha.nama', 'Catat Bebek'),
        );
    }

    /**
     * @return array<int, string>
     */
    private function buatKodePemulihan(int $jumlah = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $codes[] = sprintf(
                '%s-%s',
                strtoupper(bin2hex(random_bytes(2))),
                strtoupper(bin2hex(random_bytes(2))),
            );
        }

        return $codes;
    }

    private function normalisasiKode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }
}
