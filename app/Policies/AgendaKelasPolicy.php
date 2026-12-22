<?php

namespace App\Policies;

use App\Models\AgendaKelas;
use App\Models\User;

class AgendaKelasPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->adalahMasterDeveloper() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru', 'siswa'], true);
    }

    public function view(User $user, AgendaKelas $agendaKelas): bool
    {
        if ($user->adalahGuru()) {
            return $user->guru?->id === $agendaKelas->guru_id;
        }

        if ($user->adalahWaliKelas()) {
            return $user->kelasWaliAktif()?->id === $agendaKelas->kelas_id
                || $user->guru?->id === $agendaKelas->guru_id;
        }

        if ($user->adalahSiswa()) {
            return $user->siswa?->kelas_id === $agendaKelas->kelas_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        if ($user->adalahGuru()) {
            return $user->guru !== null;
        }

        if ($user->adalahWaliKelas()) {
            return $user->guru !== null || $user->kelasWaliAktif() !== null;
        }

        return false;
    }

    public function update(User $user, AgendaKelas $agendaKelas): bool
    {
        if ($user->adalahGuru()) {
            return $user->guru?->id === $agendaKelas->guru_id;
        }

        if ($user->adalahWaliKelas()) {
            return $user->kelasWaliAktif()?->id === $agendaKelas->kelas_id
                || $user->guru?->id === $agendaKelas->guru_id;
        }

        return false;
    }

    public function delete(User $user, AgendaKelas $agendaKelas): bool
    {
        return $this->update($user, $agendaKelas);
    }
}