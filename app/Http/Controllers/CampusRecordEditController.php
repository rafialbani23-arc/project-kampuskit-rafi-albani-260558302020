<?php

namespace App\Http\Controllers;

use App\Support\Campus\EditPages;
use Illuminate\Support\Facades\Gate;

class CampusRecordEditController extends Controller
{
    public function __invoke(int $record, string $module)
    {
        abort_unless(isset(EditPages::ALL[$module]), 404);
        $definition = EditPages::ALL[$module];
        $query = $definition[1]::query();
        if (! in_array($module, ['opportunities', 'events', 'hotline'], true)) {
            $query->where('user_id', auth()->id());
        }
        $model = $query->findOrFail($record);
        Gate::authorize('manage-campus-record', $model);

        return view('campus.record-editor', ['definition' => $definition, 'recordId' => $model->id]);
    }
}
