<?php

namespace App\Policies;

use App\Models\Guru;
use App\Models\User;

class GuruPolicy
{
    public function before(User $user, string$ability): ?bool
    {
        return $user->adalahMasterDeveloper() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru'], true);
    }

    public function view(User $user, Guru$guru): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru'], true);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Guru$guru): bool
    {
        return false;
    }

    public function delete(User $user, Guru$guru): bool
    {
        return false;
    }

    public function lihatTandaTangan(User $user, Guru$guru): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru'], true);
    }

    public function ubahTandaTangan(User $user, Guru$guru): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru'], true)
            && $user->guru?->id ===$guru->id;
    }
}