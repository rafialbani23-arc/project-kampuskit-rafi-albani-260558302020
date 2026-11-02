<?php

namespace App\Policies;

use App\Models\AcademicCourse;
use App\Models\AcademicSemester;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AcademicCoursePolicy
{
    public function create(User $user, AcademicSemester $semester): Response
    {
        return $user->id === $semester->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function view(User $user, AcademicCourse $course): Response
    {
        return $this->create($user, $course->academicSemester);
    }

    public function update(User $user, AcademicCourse $course): Response
    {
        return $this->view($user, $course);
    }

    public function delete(User $user, AcademicCourse $course): Response
    {
        return $this->view($user, $course);
    }
}
