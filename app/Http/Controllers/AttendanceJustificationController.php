<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceJustificationController extends Controller
{
    /** Accepte ou refuse un justificatif d'absence ou de retard en attente. */
    public function review(Request $request, string $id)
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected']);

        $row = DB::table('attendance_justifications')
            ->join('attendances', 'attendances.id', '=', 'attendance_justifications.attendance_id')
            ->join('users', 'users.id', '=', 'attendances.student_id')
            ->where('attendance_justifications.id', $id)
            ->first(['users.school_id', 'attendance_justifications.status']);
        abort_unless($row, 404);

        // Un administrateur d'école ne traite que les justificatifs de son école
        $schoolId = Auth::user()->school_id;
        abort_if($schoolId && $row->school_id !== $schoolId, 403);

        if ($row->status !== 'pending') {
            return redirect()->back()->with('error', 'Ce justificatif a déjà été traité.');
        }

        DB::table('attendance_justifications')->where('id', $id)->update([
            'status' => $data['status'], 'reviewed_by' => Auth::id(), 'reviewed_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', $data['status'] === 'approved' ? 'Justificatif accepté.' : 'Justificatif refusé.');
    }
}
