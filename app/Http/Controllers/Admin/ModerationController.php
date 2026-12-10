<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\MarketListing;
use App\Models\Note;
use App\Support\SchemaReadiness;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ModerationController extends Controller
{
    public const TYPES = ['notes' => 'Catatan publik', 'marketplace' => 'Listing marketplace', 'topics' => 'Topik forum', 'replies' => 'Balasan forum'];

    private function query(string $type)
    {
        $query = match ($type) {
            'notes' => Note::where('visibility', 'public'), 'marketplace' => MarketListing::query(),
            'topics' => ForumTopic::query(), 'replies' => ForumReply::query(), default => abort(404),
        };

        return $query->withoutGlobalScope('moderation');
    }

    public function index(Request $request)
    {
        $data = $request->validate(['type' => ['nullable', Rule::in(array_keys(self::TYPES))], 'state' => ['nullable', Rule::in(['visible', 'hidden'])], 'sort' => ['nullable', Rule::in(['newest', 'oldest'])], 'q' => 'nullable|string|max:120']);
        $type = $data['type'] ?? 'notes';
        $state = $data['state'] ?? 'visible';
        $search = trim($data['q'] ?? '');
        $sort = $data['sort'] ?? 'newest';
        $column = $type === 'replies' ? 'body' : 'title';
        $query = $this->query($type);
        $ready = app(SchemaReadiness::class)->column($query->getModel()->getTable(), 'moderated_at');
        if ($ready) {
            $state === 'hidden' ? $query->whereNotNull('moderated_at') : $query->whereNull('moderated_at');
        } elseif ($state === 'hidden') {
            $query->whereRaw('1=0');
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
        $rows = $query->select(['id', 'user_id', $column, 'created_at', ...($ready ? ['moderated_at'] : [])])->when($search !== '', fn ($q) => $q->whereRaw($column." LIKE ? ESCAPE '\\'", [$like]))->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc')->paginate(20)->withQueryString();

        return view('admin.moderation', compact('rows', 'type', 'state', 'search', 'sort', 'column', 'ready'));
    }

    public function destroy(Request $request, string $type, int $record)
    {
        return $this->moderate($request, $type, $record, false);
    }

    public function restore(Request $request, string $type, int $record)
    {
        return $this->moderate($request, $type, $record, true);
    }

    private function moderate(Request $request, string $type, int $record, bool $restore)
    {
        $query = $this->query($type);
        abort_unless(app(SchemaReadiness::class)->column($query->getModel()->getTable(), 'moderated_at') && Schema::hasTable('academic_audit_logs'), 503, 'Moderasi aman menunggu penerapan migration.');
        $data = $request->validate(['reason' => 'required|string|min:3|max:2000']);
        DB::transaction(function () use ($query, $request, $type, $record, $restore, $data) {
            $model = $query->lockForUpdate()->findOrFail($record);
            if (($model->moderated_at === null) === $restore) {
                return;
            }
            $before = ['moderated_at' => $model->moderated_at];
            $model->forceFill(['moderated_at' => $restore ? null : now()])->save();
            DB::table('academic_audit_logs')->insert([
                'actor_id' => $request->user()->id, 'student_id' => $model->user_id,
                'subject_type' => 'moderation_'.$type, 'subject_id' => $model->id, 'action' => $restore ? 'restored' : 'hidden',
                'before' => json_encode($before, JSON_THROW_ON_ERROR), 'after' => json_encode(['moderated_at' => $model->moderated_at], JSON_THROW_ON_ERROR),
                'reason' => $data['reason'], 'created_at' => now(),
            ]);
        });

        return to_route('admin.moderation.index', ['type' => $type, 'state' => $restore ? 'visible' : 'hidden'])->with('status', $restore ? 'Konten dipulihkan.' : 'Konten disembunyikan. Data dan lampiran tetap tersimpan.');
    }
}
