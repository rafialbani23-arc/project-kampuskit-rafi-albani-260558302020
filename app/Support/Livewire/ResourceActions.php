<?php

namespace App\Support\Livewire;

use App\Http\Controllers;
use App\Http\Requests;
use App\Models;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** A closed adapter to existing HTTP application actions, never a client-provided class or method. */
class ResourceActions
{
    public function definition(string $resource): array
    {
        return match ($resource) {
            'tasks' => [Models\Task::class, Controllers\TaskController::class, 'task', Requests\StoreTaskRequest::class, Requests\UpdateTaskRequest::class, ['title', 'description', 'deadline', 'priority', 'status']],
            'schedules' => [Models\Schedule::class, Controllers\ScheduleController::class, 'schedule', Requests\StoreScheduleRequest::class, Requests\UpdateScheduleRequest::class, ['course_name', 'lecturer', 'day_of_week', 'start_time', 'end_time', 'room', 'notes']],
            'notes' => [Models\Note::class, Controllers\NoteController::class, 'note', Requests\StoreNoteRequest::class, Requests\UpdateNoteRequest::class, ['title', 'course_name', 'content', 'visibility']],
            'semesters' => [Models\AcademicSemester::class, Controllers\AcademicSemesterController::class, 'semester', Requests\AcademicSemesterRequest::class, Requests\AcademicSemesterRequest::class, ['name', 'academic_year', 'semester_number']],
            'courses' => [Models\AcademicCourse::class, Controllers\AcademicCourseController::class, 'course', Requests\AcademicCourseRequest::class, Requests\AcademicCourseRequest::class, ['course_name', 'course_code', 'credits', 'grade']],
            default => abort(404),
        };
    }

    public function context(string $resource, ?int $id, ?int $parent): array
    {
        abort_unless(auth()->check(), 401);
        [$class, , $parameter] = $this->definition($resource);
        $parameters = [];
        if ($resource === 'courses') {
            $parameters['semester'] = Models\AcademicSemester::findOrFail($parent);
            Gate::authorize('view', $parameters['semester']);
            $model = $id ? $parameters['semester']->courses()->findOrFail($id) : new $class;
        } else {
            $model = $id ? $class::findOrFail($id) : new $class;
        }
        if ($id) {
            $parameters[$parameter] = $model;
        }

        return [$model, $parameters];
    }

    public function authorize(string $resource, ?int $id, ?int $parent, string $ability): array
    {
        [$model, $parameters] = $this->context($resource, $id, $parent);
        Gate::authorize($ability, $id ? $model : ($resource === 'courses' ? [get_class($model), $parameters['semester']] : get_class($model)));

        return [$model, $parameters];
    }

    public function validatedRequest(string $class, array $input, array $parameters): FormRequest
    {
        // Same normalization as the HTTP middleware; no second validation rule set.
        $input = array_map(fn ($value) => is_string($value) ? (Str::trim($value) === '' ? null : Str::trim($value)) : $value, $input);
        $request = $class::create('/', 'POST', $input);
        $request->setContainer(app());
        $request->setUserResolver(fn () => auth()->user());
        $route = new Route('POST', '/', fn () => null);
        $route->bind(Request::create('/'));
        foreach ($parameters as $name => $model) {
            $route->setParameter($name, $model);
        }
        $request->setRouteResolver(fn () => $route);
        abort_unless($request->authorize(), 403);
        $validator = Validator::make($request->all(), $request->rules(), $request->messages());
        if (method_exists($request, 'after')) {
            foreach ($request->after() as $callback) {
                $validator->after($callback);
            }
        }
        $request->setValidator($validator);
        $validator->validate();

        return $request;
    }

    public function save(string $resource, ?int $id, ?int $parent, array $input)
    {
        return DB::transaction(function () use ($resource, $id, $parent, $input) {
            [, $controller, , $store, $update] = $this->definition($resource);
            [, $parameters] = $this->authorize($resource, $id, $parent, $id ? 'update' : 'create');
            $request = $this->validatedRequest($id ? $update : $store, $input, $parameters);

            return $this->callController([app($controller), $id ? 'update' : 'store'], ['request' => $request, ...$parameters]);
        });
    }

    private function callController(array $action, array $parameters)
    {
        // Livewire's Redirector skips rendering as soon as to_route() is constructed.
        // HTTP controllers return ordinary responses; only the component decides to navigate.
        $original = app('redirect');
        $native = new Redirector(app('url'));
        $native->setSession(app('session.store'));
        app()->instance('redirect', $native);
        try {
            return app()->call($action, $parameters);
        } finally {
            app()->instance('redirect', $original);
        }
    }

    public function readNotification(?string $id)
    {
        abort_unless(auth()->check(), 401);

        // Recipient scoping and read-only-to-other-users rules remain in the HTTP controller.
        return $this->callController([app(Controllers\NotificationController::class), $id === null ? 'markAllRead' : 'markRead'], ['request' => request(), ...($id === null ? [] : ['notification' => $id])]);
    }

    public function delete(string $resource, int $id, ?int $parent = null)
    {
        return DB::transaction(function () use ($resource, $id, $parent) {
            [, $controller] = $this->definition($resource);
            [, $parameters] = $this->authorize($resource, $id, $parent, 'delete');

            return $this->callController([app($controller), 'destroy'], $parameters);
        });
    }
}
