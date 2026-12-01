<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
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

        $subjects = $teacher->subjects()
            ->where('subjects.is_active', true)
            ->wherePivot('status', 'approved')
            ->select('subjects.id', 'subjects.name', 'subjects.code')
            ->orderBy('subjects.name')
            ->get();

        $subjectIds = $subjects->pluck('id');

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
        $validated = $this->validateExam($request);

        $teacher = Auth::user();

        $this->ensureApprovedSubject(
            $teacher,
            $validated['subject_id']
        );

        $this->ensureValidQuestions(
            $validated['questions'],
            $validated['subject_id']
        );

        DB::transaction(function () use ($validated, $teacher) {
            $exam = Exam::create([
                'subject_id' => $validated['subject_id'],
                'created_by' => $teacher->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'duration_minutes' => $validated['duration_minutes'],
                'total_score' => 10.00,
                'status' => 'draft',
            ]);

            $this->syncExamQuestions(
                $exam,
                $validated['questions']
            );
        });

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Tạo đề thi thành công!');
    }

    /**
     * Xem chi tiết đề thi.
     */
    public function show($id)
    {
        $exam = $this->findOwnedExam($id);

        $exam->load([
            'subject:id,name,code',
            'examQuestions.question' => function ($query) {
                $query->with([
                    'chapter:id,name',
                    'bloomLevel:id,name',
                    'options:id,question_id,content,position,is_correct',
                ]);
            },
        ]);

        return Inertia::render('Teacher/Exams/Show', [
            'exam' => $exam,
        ]);
    }

    /**
     * Trang chỉnh sửa đề thi.
     */
    public function edit($id)
    {
        $exam = $this->findOwnedExam($id);

        $teacher = Auth::user();

        $subjects = $teacher->subjects()
            ->where('subjects.is_active', true)
            ->wherePivot('status', 'approved')
            ->select('subjects.id', 'subjects.name', 'subjects.code')
            ->orderBy('subjects.name')
            ->get();

        $subjectIds = $subjects->pluck('id');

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

        $selectedQuestions = $exam->examQuestions()
            ->get(['question_id', 'position', 'score'])
            ->map(fn ($item) => [
                'id' => $item->question_id,
                'position' => $item->position,
                'score' => (float) $item->score,
            ]);

        return Inertia::render('Teacher/Exams/Edit', [
            'exam' => $exam,
            'subjects' => $subjects,
            'questions' => $questions,
            'selectedQuestions' => $selectedQuestions,
        ]);
    }

    /**
     * Cập nhật đề thi.
     */
    public function update(Request $request, $id)
    {
        $exam = $this->findOwnedExam($id);

        $validated = $this->validateExam($request);

        $teacher = Auth::user();

        $this->ensureApprovedSubject(
            $teacher,
            $validated['subject_id']
        );

        $this->ensureValidQuestions(
            $validated['questions'],
            $validated['subject_id']
        );

        DB::transaction(function () use ($exam, $validated) {
            $exam->update([
                'subject_id' => $validated['subject_id'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'duration_minutes' => $validated['duration_minutes'],
                'total_score' => 10.00,
            ]);

            $exam->examQuestions()->delete();

            $this->syncExamQuestions(
                $exam,
                $validated['questions']
            );
        });

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Cập nhật đề thi thành công!');
    }

    /**
     * Xóa đề thi.
     */
    public function destroy($id)
    {
        $exam = $this->findOwnedExam($id);

        DB::transaction(function () use ($exam) {
            $exam->examQuestions()->delete();
            $exam->delete();
        });

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Xóa đề thi thành công!');
    }

    /**
     * Xuất bản, đóng hoặc mở lại đề thi.
     */
    public function updateStatus(Request $request, $id)
    {
        $exam = $this->findOwnedExam($id);

        $validated = $request->validate([
            'status' => ['required', 'in:published,closed'],
        ]);

        $newStatus = $validated['status'];

        // Các trạng thái được phép chuyển đổi.
        $allowedTransitions = [
            'draft' => ['published'],
            'published' => ['closed'],
            'closed' => ['published'],
        ];

        $allowedStatuses = $allowedTransitions[$exam->status] ?? [];

        if (!in_array($newStatus, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => 'Không thể chuyển trạng thái đề thi theo yêu cầu.',
            ]);
        }

        // Kiểm tra đề thi có câu hỏi trước khi xuất bản.
        if (
            $newStatus === 'published'
            && !$exam->questions()->exists()
        ) {
            throw ValidationException::withMessages([
                'status' => 'Đề thi phải có ít nhất một câu hỏi trước khi xuất bản.',
            ]);
        }

        $exam->update([
            'status' => $newStatus,
        ]);

        $messages = [
            'published' => 'Đã xuất bản đề thi thành công!',
            'closed' => 'Đã đóng đề thi thành công!',
        ];

        return redirect()
            ->back()
            ->with('success', $messages[$newStatus]);
    }

    /**
     * Kiểm tra đề thi có thuộc giảng viên đang đăng nhập.
     */
    private function findOwnedExam($id): Exam
    {
        return Exam::where('created_by', Auth::id())
            ->findOrFail($id);
    }

    /**
     * Validate dữ liệu đề thi.
     */
    private function validateExam(Request $request): array
    {
        return $request->validate([
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id',
            ],
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'duration_minutes' => [
                'required',
                'integer',
                'min:1',
                'max:300',
            ],
            'questions' => [
                'required',
                'array',
                'min:1',
            ],
            'questions.*.id' => [
                'required',
                'integer',
                'distinct',
                'exists:questions,id',
            ],
            'questions.*.score' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],
        ], [
            'subject_id.required' => 'Vui lòng chọn môn học.',
            'title.required' => 'Vui lòng nhập tên đề thi.',
            'duration_minutes.required' => 'Vui lòng nhập thời gian làm bài.',
            'duration_minutes.min' => 'Thời gian làm bài phải ít nhất 1 phút.',
            'questions.required' => 'Vui lòng chọn ít nhất một câu hỏi.',
            'questions.min' => 'Đề thi phải có ít nhất một câu hỏi.',
        ]);
    }

    /**
     * Kiểm tra giảng viên đã được duyệt môn học.
     */
    private function ensureApprovedSubject(
        $teacher,
        int $subjectId
    ): void {
        $hasApprovedSubject = $teacher->subjects()
            ->where('subjects.id', $subjectId)
            ->where('subjects.is_active', true)
            ->wherePivot('status', 'approved')
            ->exists();

        if (!$hasApprovedSubject) {
            throw ValidationException::withMessages([
                'subject_id' => 'Bạn chưa được Admin duyệt giảng dạy môn học này.',
            ]);
        }
    }

    /**
     * Kiểm tra câu hỏi thuộc đúng môn và đang hoạt động.
     */
    private function ensureValidQuestions(
        array $questions,
        int $subjectId
    ): void {
        $questionIds = collect($questions)->pluck('id');

        $validQuestionCount = Question::whereIn('id', $questionIds)
            ->where('subject_id', $subjectId)
            ->where('status', 'active')
            ->count();

        if ($validQuestionCount !== $questionIds->count()) {
            throw ValidationException::withMessages([
                'questions' => 'Có câu hỏi không hợp lệ hoặc không thuộc môn học đã chọn.',
            ]);
        }
    }

    /**
     * Gắn câu hỏi vào đề thi và tự động phân bổ tổng 10 điểm.
     */
    private function syncExamQuestions(
        Exam $exam,
        array $questions
    ): void {
        $questions = array_values($questions);

        $totalQuestions = count($questions);

        if ($totalQuestions === 0) {
            return;
        }

        // Tổng điểm 10 tương ứng 10.000.000 đơn vị.
        $totalUnits = 10_000_000;

        // Điểm cơ bản mỗi câu, giữ 6 chữ số thập phân.
        $baseUnits = intdiv($totalUnits, $totalQuestions);

        foreach ($questions as $index => $question) {
            // Câu cuối nhận phần điểm còn lại để tổng luôn bằng 10.
            if ($index === $totalQuestions - 1) {
                $scoreUnits = $totalUnits
                    - ($baseUnits * ($totalQuestions - 1));
            } else {
                $scoreUnits = $baseUnits;
            }

            $score = number_format(
                $scoreUnits / 1_000_000,
                6,
                '.',
                ''
            );

            $exam->examQuestions()->create([
                'question_id' => $question['id'],
                'position' => $index + 1,
                'score' => $score,
            ]);
        }
    }
}
