<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\User;

class KelasPolicy
{
    public function before(User $user, string$ability): ?bool
    {
        return $user->adalahMasterDeveloper() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru'], true);
    }

    public function view(User $user, Kelas$kelas): bool
    {
        return in_array($user->role, ['wali_kelas', 'guru'], true);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Kelas$kelas): bool
    {
        return false;
    }

    public function delete(User $user, Kelas$kelas): bool
    {
        return false;
    }
}