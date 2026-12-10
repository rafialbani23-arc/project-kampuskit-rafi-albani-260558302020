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
        return $user->managesAcademics();
    }

    public function view(User $user, AcademicSemester $semester): Response
    {
        return ($user->id === $semester->user_id || ($user->managesAcademics() && $semester->user->role === User::ROLE_USER)) ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, AcademicSemester $semester): Response
    {
        return $user->managesAcademics() ? $this->view($user, $semester) : ($user->id === $semester->user_id ? Response::deny() : Response::denyAsNotFound());
    }

    public function delete(User $user, AcademicSemester $semester): Response
    {
        return $user->managesAcademics() ? $this->view($user, $semester) : ($user->id === $semester->user_id ? Response::deny() : Response::denyAsNotFound());
    }
}
