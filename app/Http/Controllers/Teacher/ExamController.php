<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ExamController extends Controller
{
    /**
     * Danh sách đề thi của giảng viên.
     */
    public function index()
    {
        $exams = Exam::with('subject:id,name,code')
            ->where('created_by', Auth::id())
            ->withCount('questions')
            ->latest()
            ->paginate(10);

        return Inertia::render('Teacher/Exams/Index', [
            'exams' => $exams,
        ]);
    }

    /**
     * Trang tạo đề thi thủ công.
     */
    public function create()
    {
        $teacher = Auth::user();

        // Chỉ lấy môn học đã được Admin duyệt.
        $subjects = $teacher->subjects()
            ->where('subjects.is_active', true)
            ->wherePivot('status', 'approved')
            ->select('subjects.id', 'subjects.name', 'subjects.code')
            ->orderBy('subjects.name')
            ->get();

        $subjectIds = $subjects->pluck('id');

        // Chỉ lấy câu hỏi đang hoạt động thuộc các môn được duyệt.
        $questions = Question::with([
                'subject:id,name',
                'chapter:id,name',
                'bloomLevel:id,name',
                'options:id,question_id,content,position,is_correct',
            ])
            ->whereIn('subject_id', $subjectIds)
            ->where('status', 'active')
            ->orderBy('subject_id')
            ->orderBy('id')
            ->get();

        return Inertia::render('Teacher/Exams/Create', [
            'subjects' => $subjects,
            'questions' => $questions,
        ]);
    }

    /**
     * Lưu đề thi mới.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],

            'questions' => ['required', 'array', 'min:1'],
            'questions.*.id' => [
                'required',
                'integer',
                'distinct',
                'exists:questions,id',
            ],
            'questions.*.score' => [
                'required',
                'numeric',
                'min:0.01',
                'max:100',
            ],
        ], [
            'subject_id.required' => 'Vui lòng chọn môn học.',
            'title.required' => 'Vui lòng nhập tên đề thi.',
            'duration_minutes.required' => 'Vui lòng nhập thời gian làm bài.',
            'duration_minutes.min' => 'Thời gian làm bài phải ít nhất 1 phút.',
            'questions.required' => 'Vui lòng chọn ít nhất một câu hỏi.',
            'questions.min' => 'Đề thi phải có ít nhất một câu hỏi.',
            'questions.*.score.required' => 'Vui lòng nhập điểm cho từng câu hỏi.',
        ]);

        $teacher = Auth::user();

        // Kiểm tra giảng viên đã được duyệt môn học hay chưa.
        $hasApprovedSubject = $teacher->subjects()
            ->where('subjects.id', $validated['subject_id'])
            ->where('subjects.is_active', true)
            ->wherePivot('status', 'approved')
            ->exists();

        if (!$hasApprovedSubject) {
            throw ValidationException::withMessages([
                'subject_id' => 'Bạn chưa được Admin duyệt giảng dạy môn học này.',
            ]);
        }

        $questionIds = collect($validated['questions'])
            ->pluck('id');

        // Kiểm tra tất cả câu hỏi thuộc đúng môn học và đang hoạt động.
        $validQuestionCount = Question::whereIn('id', $questionIds)
            ->where('subject_id', $validated['subject_id'])
            ->where('status', 'active')
            ->count();

        if ($validQuestionCount !== $questionIds->count()) {
            throw ValidationException::withMessages([
                'questions' => 'Có câu hỏi không hợp lệ hoặc không thuộc môn học đã chọn.',
            ]);
        }

        // Tính tổng điểm từ điểm từng câu.
        $totalScore = collect($validated['questions'])
            ->sum(fn ($question) => (float) $question['score']);

        DB::transaction(function () use ($validated, $teacher, $totalScore) {
            $exam = Exam::create([
                'subject_id' => $validated['subject_id'],
                'created_by' => $teacher->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'duration_minutes' => $validated['duration_minutes'],
                'total_score' => $totalScore,
                'status' => 'draft',
            ]);

            foreach ($validated['questions'] as $index => $question) {
                $exam->examQuestions()->create([
                    'question_id' => $question['id'],
                    'position' => $index + 1,
                    'score' => $question['score'],
                ]);
            }
        });

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Tạo đề thi thành công!');
    }
}
