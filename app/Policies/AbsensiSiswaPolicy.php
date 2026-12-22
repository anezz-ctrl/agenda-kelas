<?php

namespace App\Policies;

use App\Models\AbsensiSiswa;
use App\Models\User;

class AbsensiSiswaPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->adalahMasterDeveloper() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru', 'siswa'], true);
    }

    public function view(User $user, AbsensiSiswa $absensiSiswa): bool
    {
        if ($user->adalahGuru()) {
            return true;
        }

        if ($user->adalahWaliKelas()) {
            return $user->kelasWaliAktif()?->id === $absensiSiswa->kelas_id;
        }

        if ($user->adalahSiswa()) {
            return $user->siswa?->kelas_id === $absensiSiswa->kelas_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        if ($user->adalahWaliKelas()) {
            return $user->kelasWaliAktif() !== null;
        }

        if ($user->adalahSiswa()) {
            return $user->adalahPerwakilanKelas();
        }

        return false;
    }

    public function update(User $user, AbsensiSiswa $absensiSiswa): bool
    {
        if ($user->adalahWaliKelas()) {
            return $user->kelasWaliAktif()?->id === $absensiSiswa->kelas_id;
        }

        if ($user->adalahSiswa()) {
            return $user->adalahPerwakilanKelas()
                && $user->siswa?->kelas_id === $absensiSiswa->kelas_id;
        }

        return false;
    }

    public function delete(User $user, AbsensiSiswa $absensiSiswa): bool
    {
        return $this->update($user, $absensiSiswa);
    }
}