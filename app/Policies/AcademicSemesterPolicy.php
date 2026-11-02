<?php

namespace App\Policies;

use App\Models\AcademicSemester;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AcademicSemesterPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, AcademicSemester $semester): Response
    {
        return $user->id === $semester->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, AcademicSemester $semester): Response
    {
        return $this->view($user, $semester);
    }

    public function delete(User $user, AcademicSemester $semester): Response
    {
        return $this->view($user, $semester);
    }
}
