<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Major;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class MajorRegistrationController extends Controller
{
    /**
     * Hiển thị chuyên ngành, môn học và trạng thái đăng ký.
     */
    public function index(Request $request)
    {
        $teacherId = $request->user()->id;

        // Lấy trạng thái đăng ký chuyên ngành.
        $majorRegistrations = DB::table('teacher_major')
            ->where('user_id', $teacherId)
            ->get()
            ->keyBy('major_id');

        // Lấy trạng thái đăng ký môn học.
        $subjectRegistrations = DB::table('subject_teacher')
            ->where('user_id', $teacherId)
            ->get()
            ->keyBy(function ($item) {
                return $item->major_id . '-' . $item->subject_id;
            });

        $majors = Major::where('is_active', true)
            ->with([
                'subjects' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('name');
                },
            ])
            ->orderBy('name')
            ->get()
            ->map(function ($major) use (
                $majorRegistrations,
                $subjectRegistrations
            ) {
                $majorRegistration = $majorRegistrations->get($major->id);

                $subjects = $major->subjects->map(function ($subject) use (
                    $major,
                    $subjectRegistrations
                ) {
                    $key = $major->id . '-' . $subject->id;
                    $registration = $subjectRegistrations->get($key);

                    return [
                        'id' => $subject->id,
                        'name' => $subject->name,
                        'code' => $subject->code,
                        'is_active' => $subject->is_active,
                        'registration' => $registration ? [
                            'status' => $registration->status,
                            'reviewed_at' => $registration->reviewed_at,
                            'rejection_reason' => $registration->rejection_reason,
                        ] : null,
                    ];
                });

                return [
                    'id' => $major->id,
                    'name' => $major->name,
                    'code' => $major->code,
                    'description' => $major->description,
                    'subjects' => $subjects,
                    'registration' => $majorRegistration ? [
                        'status' => $majorRegistration->status,
                        'reviewed_at' => $majorRegistration->reviewed_at,
                        'rejection_reason' => $majorRegistration->rejection_reason,
                    ] : null,
                ];
            });

        return Inertia::render('Teacher/MajorRegistration/Index', [
            'majors' => $majors,
        ]);
    }

    /**
     * Giảng viên đăng ký chuyên ngành.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'major_id' => [
                'required',
                'integer',
                'exists:majors,id',
            ],
        ]);

        $teacherId = $request->user()->id;

        $major = Major::where('is_active', true)
            ->findOrFail($validated['major_id']);

        $registration = DB::table('teacher_major')
            ->where('user_id', $teacherId)
            ->where('major_id', $major->id)
            ->first();

        if ($registration) {
            if ($registration->status === 'approved') {
                throw ValidationException::withMessages([
                    'major_id' => 'Bạn đã được duyệt chuyên ngành này.',
                ]);
            }

            if ($registration->status === 'pending') {
                throw ValidationException::withMessages([
                    'major_id' => 'Đăng ký chuyên ngành này đang chờ Admin phê duyệt.',
                ]);
            }

            // Cho phép đăng ký lại nếu lần trước bị từ chối.
            DB::table('teacher_major')
                ->where('id', $registration->id)
                ->update([
                    'status' => 'pending',
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'rejection_reason' => null,
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('teacher_major')->insert([
                'user_id' => $teacherId,
                'major_id' => $major->id,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()
            ->route('teacher.major-registration.index')
            ->with(
                'success',
                'Đăng ký chuyên ngành thành công. Vui lòng chờ Admin phê duyệt.'
            );
    }

    /**
     * Giảng viên đăng ký môn học thuộc chuyên ngành đã được duyệt.
     */
    public function storeSubject(Request $request)
    {
        $validated = $request->validate([
            'major_id' => [
                'required',
                'integer',
                'exists:majors,id',
            ],
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id',
            ],
        ]);

        $teacherId = $request->user()->id;

        $major = Major::where('is_active', true)
            ->findOrFail($validated['major_id']);

        $subject = Subject::where('is_active', true)
            ->findOrFail($validated['subject_id']);

        // Kiểm tra chuyên ngành đã được Admin duyệt.
        $majorApproved = DB::table('teacher_major')
            ->where('user_id', $teacherId)
            ->where('major_id', $major->id)
            ->where('status', 'approved')
            ->exists();

        if (!$majorApproved) {
            throw ValidationException::withMessages([
                'subject_id' => 'Bạn cần được Admin duyệt chuyên ngành trước khi đăng ký môn học.',
            ]);
        }

        // Kiểm tra môn học thực sự thuộc chuyên ngành.
        $belongsToMajor = $major->subjects()
            ->where('subjects.id', $subject->id)
            ->exists();

        if (!$belongsToMajor) {
            throw ValidationException::withMessages([
                'subject_id' => 'Môn học không thuộc chuyên ngành đã chọn.',
            ]);
        }

        $registration = DB::table('subject_teacher')
            ->where('user_id', $teacherId)
            ->where('major_id', $major->id)
            ->where('subject_id', $subject->id)
            ->first();

        if ($registration) {
            if ($registration->status === 'approved') {
                throw ValidationException::withMessages([
                    'subject_id' => 'Bạn đã được duyệt môn học này.',
                ]);
            }

            if ($registration->status === 'pending') {
                throw ValidationException::withMessages([
                    'subject_id' => 'Đăng ký môn học này đang chờ Admin phê duyệt.',
                ]);
            }

            // Cho phép đăng ký lại nếu lần trước bị từ chối.
            DB::table('subject_teacher')
                ->where('id', $registration->id)
                ->update([
                    'status' => 'pending',
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'rejection_reason' => null,
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('subject_teacher')->insert([
                'user_id' => $teacherId,
                'major_id' => $major->id,
                'subject_id' => $subject->id,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()
            ->route('teacher.major-registration.index')
            ->with(
                'success',
                'Đăng ký môn học thành công. Vui lòng chờ Admin phê duyệt.'
            );
    }
}
