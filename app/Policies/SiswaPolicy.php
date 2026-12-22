<?php

namespace App\Policies;

use App\Models\Siswa;
use App\Models\User;

class SiswaPolicy
{
    public function before(User $user, string$ability): ?bool
    {
        return $user->adalahMasterDeveloper() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru'], true);
    }

    public function view(User $user, Siswa$siswa): bool
    {
        if ($user->adalahGuru()) {
            return true;
        }

        if ($user->adalahWaliKelas()) {
            return $user->kelasWaliAktif()?->id ===$siswa->kelas_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->adalahWaliKelas() &&$user->kelasWaliAktif() !== null;
    }

    public function update(User $user, Siswa$siswa): bool
    {
        return $user->adalahWaliKelas()
            && $user->kelasWaliAktif()?->id ===$siswa->kelas_id;
    }

    public function delete(User $user, Siswa$siswa): bool
    {
        return $user->adalahWaliKelas()
            && $user->kelasWaliAktif()?->id ===$siswa->kelas_id;
    }
}