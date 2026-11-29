<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TeacherRegistrationController extends Controller
{
    /**
     * Hiển thị danh sách đăng ký chuyên ngành và môn học.
     */
    public function index()
    {
        // Danh sách đăng ký chuyên ngành
        $majorRegistrations = DB::table('teacher_major as tm')
            ->join('users as u', 'tm.user_id', '=', 'u.id')
            ->join('majors as m', 'tm.major_id', '=', 'm.id')
            ->select(
                'tm.id',
                'tm.user_id',
                'tm.major_id',
                'tm.status',
                'tm.rejection_reason',
                'tm.reviewed_at',
                'tm.created_at',
                'u.name as teacher_name',
                'u.email as teacher_email',
                'm.name as major_name',
                'm.code as major_code'
            )
            ->orderByRaw("CASE WHEN tm.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('tm.created_at')
            ->get();

        // Danh sách đăng ký môn học
        $subjectRegistrations = DB::table('subject_teacher as st')
            ->join('users as u', 'st.user_id', '=', 'u.id')
            ->join('majors as m', 'st.major_id', '=', 'm.id')
            ->join('subjects as s', 'st.subject_id', '=', 's.id')
            ->select(
                'st.id',
                'st.user_id',
                'st.major_id',
                'st.subject_id',
                'st.status',
                'st.rejection_reason',
                'st.reviewed_at',
                'st.created_at',
                'u.name as teacher_name',
                'u.email as teacher_email',
                'm.name as major_name',
                's.name as subject_name',
                's.code as subject_code'
            )
            ->orderByRaw("CASE WHEN st.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('st.created_at')
            ->get();

        return Inertia::render('Admin/TeacherRegistrations/Index', [
            'majorRegistrations' => $majorRegistrations,
            'subjectRegistrations' => $subjectRegistrations,
        ]);
    }

    /**
     * Duyệt đăng ký chuyên ngành.
     */
    public function approveMajor($id)
    {
        $registration = DB::table('teacher_major as tm')
            ->join('users as u', 'tm.user_id', '=', 'u.id')
            ->where('tm.id', $id)
            ->where('u.role', 'teacher')
            ->select('tm.*')
            ->first();

        abort_unless($registration, 404);

        DB::table('teacher_major')
            ->where('id', $id)
            ->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Đã duyệt đăng ký chuyên ngành.');
    }

    /**
     * Từ chối đăng ký chuyên ngành.
     */
    public function rejectMajor(Request $request, $id)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ]);

        $registration = DB::table('teacher_major as tm')
            ->join('users as u', 'tm.user_id', '=', 'u.id')
            ->where('tm.id', $id)
            ->where('u.role', 'teacher')
            ->select('tm.*')
            ->first();

        abort_unless($registration, 404);

        DB::transaction(function () use ($registration, $validated) {
            $reviewData = [
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'rejection_reason' => $validated['rejection_reason'],
                'updated_at' => now(),
            ];

            DB::table('teacher_major')
                ->where('id', $registration->id)
                ->update($reviewData);

            // Từ chối các đăng ký môn học thuộc chuyên ngành này.
            DB::table('subject_teacher')
                ->where('user_id', $registration->user_id)
                ->where('major_id', $registration->major_id)
                ->whereIn('status', ['pending', 'approved'])
                ->update($reviewData);
        });

        return back()->with('success', 'Đã từ chối đăng ký chuyên ngành.');
    }

    /**
     * Duyệt đăng ký môn học.
     */
    public function approveSubject($id)
    {
        $registration = DB::table('subject_teacher as st')
            ->join('users as u', 'st.user_id', '=', 'u.id')
            ->where('st.id', $id)
            ->where('u.role', 'teacher')
            ->select('st.*')
            ->first();

        abort_unless($registration, 404);

        // Chỉ duyệt môn học khi chuyên ngành đã được duyệt.
        $majorApproved = DB::table('teacher_major')
            ->where('user_id', $registration->user_id)
            ->where('major_id', $registration->major_id)
            ->where('status', 'approved')
            ->exists();

        if (!$majorApproved) {
            throw ValidationException::withMessages([
                'registration' => 'Giảng viên cần được duyệt chuyên ngành trước khi duyệt môn học.',
            ]);
        }

        // Kiểm tra chuyên ngành và môn học vẫn đang hoạt động,
        // đồng thời môn học vẫn thuộc chuyên ngành đã đăng ký.
        $subjectValid = DB::table('major_subject as ms')
            ->join('majors as m', 'ms.major_id', '=', 'm.id')
            ->join('subjects as s', 'ms.subject_id', '=', 's.id')
            ->where('ms.major_id', $registration->major_id)
            ->where('ms.subject_id', $registration->subject_id)
            ->where('m.is_active', true)
            ->where('s.is_active', true)
            ->exists();

        if (!$subjectValid) {
            throw ValidationException::withMessages([
                'registration' => 'Chuyên ngành hoặc môn học không còn hoạt động, hoặc môn học không thuộc chuyên ngành này.',
            ]);
        }

        DB::table('subject_teacher')
            ->where('id', $id)
            ->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Đã duyệt đăng ký môn học.');
    }

    /**
     * Từ chối đăng ký môn học.
     */
    public function rejectSubject(Request $request, $id)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ]);

        $registration = DB::table('subject_teacher as st')
            ->join('users as u', 'st.user_id', '=', 'u.id')
            ->where('st.id', $id)
            ->where('u.role', 'teacher')
            ->select('st.*')
            ->first();

        abort_unless($registration, 404);

        DB::table('subject_teacher')
            ->where('id', $id)
            ->update([
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'rejection_reason' => $validated['rejection_reason'],
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Đã từ chối đăng ký môn học.');
    }
}
