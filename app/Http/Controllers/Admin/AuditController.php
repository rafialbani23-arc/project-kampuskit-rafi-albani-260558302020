<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AuditController extends Controller
{
    public function __invoke(Request $request)
    {
        $types = ['review' => 'Tanggapan pengajuan', 'semester' => 'Semester', 'course' => 'Mata kuliah dan nilai', 'account' => 'Akses akun', 'moderation_notes' => 'Moderasi catatan', 'moderation_marketplace' => 'Moderasi marketplace', 'moderation_topics' => 'Moderasi topik', 'moderation_replies' => 'Moderasi balasan'];
        $data = $request->validate(['type' => ['nullable', Rule::in(array_keys($types))]]);
        $type = $data['type'] ?? '';
        $entries = Schema::hasTable('academic_audit_logs') ? DB::table('academic_audit_logs')
            ->leftJoin('users as actors', 'actors.id', '=', 'academic_audit_logs.actor_id')
            ->leftJoin('users as subjects', 'subjects.id', '=', 'academic_audit_logs.student_id')
            ->select('academic_audit_logs.*', 'actors.name as actor_name', 'subjects.name as student_name')
            ->when($type !== '', fn ($q) => $q->where('subject_type', $type))
            ->orderByDesc('academic_audit_logs.id')->paginate(30)->withQueryString() : null;

        return view('admin.audit', compact('entries', 'types', 'type'));
    }
}
