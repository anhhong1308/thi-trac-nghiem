<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamVariant;
use App\Models\Question;
use App\Models\Chapter;
use App\Models\BloomLevel;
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
    public function index(Request $request)
    {
        $teacher = Auth::user();

        // Các môn học đã được Admin duyệt.
        $subjects = $teacher->subjects()
            ->where('subjects.is_active', true)
            ->wherePivot('status', 'approved')
            ->select([
                'subjects.id',
                'subjects.name',
                'subjects.code',
            ])
            ->orderBy('subjects.name')
            ->get();

        $approvedSubjectIds = $subjects->pluck('id')->all();

        // Kiểm tra bộ lọc.
        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],
            'status' => [
                'nullable',
                'in:draft,published,closed',
            ],
            'subject_id' => [
                'nullable',
                'integer',
                \Illuminate\Validation\Rule::in($approvedSubjectIds),
            ],
        ]);

        // Chỉ lấy đề do giảng viên hiện tại tạo.
        $baseQuery = Exam::query()
            ->where('created_by', $teacher->id);

        // Thống kê tổng quan, không phụ thuộc bộ lọc.
        $summary = (clone $baseQuery)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("
                COALESCE(
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END),
                    0
                ) AS draft
            ")
            ->selectRaw("
                COALESCE(
                    SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END),
                    0
                ) AS published
            ")
            ->selectRaw("
                COALESCE(
                    SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END),
                    0
                ) AS closed
            ")
            ->first();

        // Truy vấn danh sách đề thi.
        $query = (clone $baseQuery)
            ->with([
                'subject:id,name,code',
            ])
            ->withCount([
                'questions',
                'variants',
                'attempts',
            ]);

        // Tìm theo tên đề, tên môn hoặc mã môn.
        if (!empty($validated['search'])) {
            $keyword = trim($validated['search']);

            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', '%' . $keyword . '%')
                    ->orWhereHas('subject', function ($subjectQuery) use ($keyword) {
                        $subjectQuery->where(function ($subQuery) use ($keyword) {
                            $subQuery
                                ->where('name', 'like', '%' . $keyword . '%')
                                ->orWhere('code', 'like', '%' . $keyword . '%');
                        });
                    });
            });
        }

        // Lọc trạng thái.
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // Lọc môn học.
        if (!empty($validated['subject_id'])) {
            $query->where('subject_id', $validated['subject_id']);
        }

        $exams = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Đối với đề ma trận, đếm số câu hỏi khác nhau
        // được sử dụng trong tất cả các mã đề.
        foreach ($exams as $exam) {
            if ($exam->variants_count > 0) {
                $exam->questions_count = DB::table('exam_variant_questions')
                    ->join(
                        'exam_variants',
                        'exam_variants.id',
                        '=',
                        'exam_variant_questions.exam_variant_id'
                    )
                    ->where('exam_variants.exam_id', $exam->id)
                    ->distinct()
                    ->count('exam_variant_questions.question_id');
            }
        }

        return Inertia::render('Teacher/Exams/Index', [
            'exams' => $exams,
            'subjects' => $subjects,

            'summary' => [
                'total' => (int) ($summary->total ?? 0),
                'draft' => (int) ($summary->draft ?? 0),
                'published' => (int) ($summary->published ?? 0),
                'closed' => (int) ($summary->closed ?? 0),
            ],

            'filters' => [
                'search' => $validated['search'] ?? '',
                'status' => $validated['status'] ?? '',
                'subject_id' => $validated['subject_id'] ?? '',
            ],
        ]);
    }

    /**
     * Trang tạo đề thi.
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
                'bloomLevel:id,name,level',
                'options:id,question_id,content,position,is_correct',
            ])
            ->whereIn('subject_id', $subjectIds)
            ->where('status', 'active')
            ->orderBy('subject_id')
            ->orderBy('id')
            ->get();

        $chapters = Chapter::query()
            ->whereIn('subject_id', $subjectIds)
            ->where('is_active', true)
            ->orderBy('subject_id')
            ->orderBy('order')
            ->get([
                'id',
                'subject_id',
                'name',
                'order',
            ]);

        $bloomLevels = BloomLevel::query()
            ->orderBy('level')
            ->get([
                'id',
                'name',
                'code',
                'level',
            ]);

        $matrixQuestionCounts = Question::query()
            ->select(
                'chapter_id',
                'bloom_level_id',
                DB::raw('COUNT(*) as total')
            )
            ->whereIn('subject_id', $subjectIds)
            ->where('status', 'active')
            ->groupBy('chapter_id', 'bloom_level_id')
            ->get()
            ->map(fn ($item) => [
                'chapter_id' => (int) $item->chapter_id,
                'bloom_level_id' => (int) $item->bloom_level_id,
                'total' => (int) $item->total,
            ]);

        return Inertia::render('Teacher/Exams/Create', [
            'subjects' => $subjects,
            'questions' => $questions,
            'chapters' => $chapters,
            'bloomLevels' => $bloomLevels,
            'matrixQuestionCounts' => $matrixQuestionCounts,
        ]);
    }

    /**
     * Lưu đề thi thủ công hoặc đề thi ma trận.
     */
    public function store(Request $request)
    {
        $mode = $request->input('generation_mode', 'manual');

        if (!in_array($mode, ['manual', 'matrix'], true)) {
            throw ValidationException::withMessages([
                'generation_mode' => 'Chế độ tạo đề không hợp lệ.',
            ]);
        }

        return $mode === 'matrix'
            ? $this->storeMatrixExam($request)
            : $this->storeManualExam($request);
    }

    /**
     * Tạo đề thủ công.
     */
    private function storeManualExam(Request $request)
    {
        $validated = $this->validateExam($request);
        $teacher = Auth::user();

        $subjectId = (int) $validated['subject_id'];

        $this->ensureApprovedSubject($teacher, $subjectId);

        $this->ensureValidQuestions(
            $validated['questions'],
            $subjectId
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
            ->with('success', 'Tạo đề thi thủ công thành công!');
    }

    /**
     * Tạo đề theo ma trận chương × Bloom.
     *
     * matrix[chapter_id][bloom_level_id] = số câu.
     *
     * Các mã đề không sử dụng trùng câu hỏi.
     */
    private function storeMatrixExam(Request $request)
    {
        $validated = $request->validate([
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
            'variant_count' => [
                'required',
                'integer',
                'min:2',
                'max:10',
            ],
            'matrix' => [
                'required',
                'array',
            ],
            'matrix.*' => [
                'required',
                'array',
            ],
            'matrix.*.*' => [
                'required',
                'integer',
                'min:0',
                'max:100',
            ],
        ], [
            'subject_id.required' => 'Vui lòng chọn môn học.',
            'title.required' => 'Vui lòng nhập tên đề thi.',
            'duration_minutes.required' => 'Vui lòng nhập thời gian làm bài.',
            'variant_count.required' => 'Vui lòng chọn số lượng mã đề.',
            'variant_count.min' => 'Phải tạo ít nhất 2 mã đề.',
            'variant_count.max' => 'Chỉ hỗ trợ tối đa 10 mã đề.',
            'matrix.required' => 'Vui lòng thiết lập ma trận đề thi.',
            'matrix.*.*.integer' => 'Số câu trong mỗi ô phải là số nguyên.',
            'matrix.*.*.min' => 'Số câu không được âm.',
        ]);

        $teacher = Auth::user();

        $subjectId = (int) $validated['subject_id'];
        $variantCount = (int) $validated['variant_count'];

        $this->ensureApprovedSubject($teacher, $subjectId);

        $matrix = $this->normalizeMatrix($validated['matrix']);

        if (empty($matrix)) {
            throw ValidationException::withMessages([
                'matrix' => 'Vui lòng chọn ít nhất một ô có số câu lớn hơn 0.',
            ]);
        }

        $chapterIds = array_keys($matrix);

        $bloomIds = collect($matrix)
            ->flatMap(fn ($row) => array_keys($row))
            ->unique()
            ->values()
            ->all();

        // Kiểm tra chương thuộc môn học và đang hoạt động.
        $validChapters = Chapter::query()
            ->whereIn('id', $chapterIds)
            ->where('subject_id', $subjectId)
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($validChapters) !== count($chapterIds)) {
            throw ValidationException::withMessages([
                'matrix' => 'Có chương không thuộc môn học hoặc đã ngừng hoạt động.',
            ]);
        }

        // Kiểm tra mức Bloom.
        $validBloomIds = BloomLevel::query()
            ->whereIn('id', $bloomIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($validBloomIds) !== count($bloomIds)) {
            throw ValidationException::withMessages([
                'matrix' => 'Có mức độ Bloom không hợp lệ.',
            ]);
        }

        // Tổng số câu trong một mã đề.
        $totalQuestions = collect($matrix)
            ->flatMap(fn ($row) => array_values($row))
            ->sum();

        if ($totalQuestions < 1 || $totalQuestions > 100) {
            throw ValidationException::withMessages([
                'matrix' => 'Mỗi mã đề phải có từ 1 đến 100 câu hỏi.',
            ]);
        }

        // Lấy ngân hàng câu hỏi hợp lệ theo từng ô ma trận.
        $candidatesByCell = [];

        foreach ($matrix as $chapterId => $bloomRow) {
            foreach ($bloomRow as $bloomId => $requiredCount) {
                if ($requiredCount < 1) {
                    continue;
                }

                $candidates = Question::query()
                    ->with('options:id,question_id,is_correct,position')
                    ->where('subject_id', $subjectId)
                    ->where('chapter_id', $chapterId)
                    ->where('bloom_level_id', $bloomId)
                    ->where('status', 'active')
                    ->get()
                    ->filter(fn (Question $question) =>
                        $this->hasValidQuestionOptions($question)
                    )
                    ->values();

                $requiredForAllVariants =
                    (int) $requiredCount * $variantCount;

                if ($candidates->count() < $requiredForAllVariants) {
                    $chapterName = Chapter::find($chapterId)?->name
                        ?? "Chương {$chapterId}";

                    $bloomName = BloomLevel::find($bloomId)?->name
                        ?? "Bloom {$bloomId}";

                    throw ValidationException::withMessages([
                        'matrix' => "Ô {$chapterName} × {$bloomName} cần "
                            . "{$requiredForAllVariants} câu hỏi khác nhau để tạo "
                            . "{$variantCount} mã đề, nhưng ngân hàng hiện chỉ có "
                            . "{$candidates->count()} câu hợp lệ. Vui lòng bổ sung câu hỏi.",
                    ]);
                }

                $cellKey = "{$chapterId}:{$bloomId}";

                $candidatesByCell[$cellKey] = [
                    'required_count' => (int) $requiredCount,
                    'questions' => $candidates,
                ];
            }
        }

        // Tạo đề và các mã đề trong một transaction.
        DB::transaction(function () use (
            $validated,
            $teacher,
            $subjectId,
            $variantCount,
            $candidatesByCell
        ) {
            $exam = Exam::create([
                'subject_id' => $subjectId,
                'created_by' => $teacher->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'duration_minutes' => $validated['duration_minutes'],
                'total_score' => 10.00,
                'status' => 'draft',
            ]);

            // Xáo trộn ngân hàng riêng cho từng ô ma trận.
            $remainingQuestionsByCell = [];

            foreach ($candidatesByCell as $cellKey => $cell) {
                $remainingQuestionsByCell[$cellKey] =
                    $cell['questions']->shuffle()->values();
            }

            // Sinh từng mã đề.
            for ($variantIndex = 0; $variantIndex < $variantCount; $variantIndex++) {
                $selectedQuestions = collect();

                foreach ($candidatesByCell as $cellKey => $cell) {
                    $requiredCount = (int) $cell['required_count'];

                    $remainingQuestions =
                        $remainingQuestionsByCell[$cellKey];

                    $selectedForCell = $remainingQuestions
                        ->take($requiredCount);

                    if ($selectedForCell->count() !== $requiredCount) {
                        throw ValidationException::withMessages([
                            'matrix' => 'Không đủ câu hỏi để tạo mã đề '
                                . $this->variantCode($variantIndex) . '.',
                        ]);
                    }

                    $selectedQuestions = $selectedQuestions->concat(
                        $selectedForCell
                    );

                    // Loại câu hỏi đã dùng khỏi danh sách.
                    $remainingQuestionsByCell[$cellKey] =
                        $remainingQuestions
                            ->slice($requiredCount)
                            ->values();
                }

                // Xáo trộn thứ tự câu hỏi.
                $selectedQuestions = $selectedQuestions
                    ->shuffle()
                    ->values();

                $variant = $exam->variants()->create([
                    'code' => $this->variantCode($variantIndex),
                    'position' => $variantIndex + 1,
                ]);

                $this->saveVariantQuestions(
                    $variant,
                    $selectedQuestions
                );
            }
        });

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Tạo đề thi theo ma trận và sinh mã đề thành công!');
    }

    /**
     * Chuẩn hóa ma trận.
     */
    private function normalizeMatrix(array $matrix): array
    {
        $normalized = [];

        foreach ($matrix as $chapterId => $bloomRow) {
            if (!is_array($bloomRow)) {
                continue;
            }

            foreach ($bloomRow as $bloomId => $count) {
                $count = (int) $count;

                if ($count > 0) {
                    $normalized[(int) $chapterId][(int) $bloomId] = $count;
                }
            }
        }

        return $normalized;
    }

    /**
     * Kiểm tra cấu trúc phương án câu hỏi.
     */
    private function hasValidQuestionOptions(Question $question): bool
    {
        $options = $question->options;

        if ($options->count() < 2) {
            return false;
        }

        $correctCount = $options
            ->filter(fn ($option) => (bool) $option->is_correct)
            ->count();

        if ($question->type === 'single_choice') {
            return $correctCount === 1;
        }

        if ($question->type === 'multiple_choice') {
            return $correctCount >= 1;
        }

        return false;
    }

    /**
     * Sinh mã A, B, C...
     */
    private function variantCode(int $index): string
    {
        return chr(ord('A') + $index);
    }

    /**
     * Lưu câu hỏi và thứ tự phương án cho một mã đề.
     * Tổng điểm của mỗi mã đề luôn bằng 10.
     */
    private function saveVariantQuestions(
        ExamVariant $variant,
        $questions
    ): void {
        $questions = $questions->values();

        $totalQuestions = $questions->count();

        if ($totalQuestions === 0) {
            return;
        }

        $totalUnits = 10_000_000;

        $baseUnits = intdiv(
            $totalUnits,
            $totalQuestions
        );

        foreach ($questions as $index => $question) {
            $scoreUnits = $index === $totalQuestions - 1
                ? $totalUnits - ($baseUnits * ($totalQuestions - 1))
                : $baseUnits;

            $variantQuestion = $variant->variantQuestions()->create([
                'question_id' => $question->id,
                'position' => $index + 1,
                'score' => number_format(
                    $scoreUnits / 1_000_000,
                    6,
                    '.',
                    ''
                ),
            ]);

            // Xáo trộn phương án của từng câu.
            foreach (
                $question->options->shuffle()->values()
                as $optionIndex => $option
            ) {
                $variantQuestion->optionOrders()->create([
                    'question_option_id' => $option->id,
                    'position' => $optionIndex + 1,
                ]);
            }
        }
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

            'variants.variantQuestions.question' => function ($query) {
                $query->with([
                    'chapter:id,name',
                    'bloomLevel:id,name',
                    'options:id,question_id,content,position,is_correct',
                ]);
            },

            'variants.variantQuestions.optionOrders.questionOption',
        ]);

        return Inertia::render('Teacher/Exams/Show', [
            'exam' => $exam,
        ]);
    }

    /**
     * Trang chỉnh sửa đề thủ công.
     *
     * Chỉ cho phép chỉnh sửa đề nháp chưa có lượt thi.
     */
    public function edit($id)
    {
        $exam = $this->findOwnedExam($id);

        $this->ensureEditableExam($exam);

        if ($exam->variants()->exists()) {
            throw ValidationException::withMessages([
                'exam' => 'Đề ma trận hiện chưa hỗ trợ chỉnh sửa trực tiếp. Vui lòng tạo đề mới nếu muốn thay đổi ma trận.',
            ]);
        }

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
            ->get([
                'question_id',
                'position',
                'score',
            ])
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
     * Cập nhật đề thủ công.
     */
    public function update(Request $request, $id)
    {
        $exam = $this->findOwnedExam($id);

        $this->ensureEditableExam($exam);

        if ($exam->variants()->exists()) {
            throw ValidationException::withMessages([
                'exam' => 'Đề ma trận hiện chưa hỗ trợ chỉnh sửa trực tiếp.',
            ]);
        }

        $validated = $this->validateExam($request);

        $teacher = Auth::user();

        $subjectId = (int) $validated['subject_id'];

        $this->ensureApprovedSubject($teacher, $subjectId);

        $this->ensureValidQuestions(
            $validated['questions'],
            $subjectId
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
     *
     * Chỉ xóa đề thủ công ở trạng thái nháp,
     * chưa có lượt thi và chưa có mã đề ma trận.
     */
    public function destroy($id)
    {
        $exam = $this->findOwnedExam($id);

        $this->ensureEditableExam($exam);

        // Không xóa đề ma trận khi chưa xử lý các bảng phụ thuộc.
        if ($exam->variants()->exists()) {
            throw ValidationException::withMessages([
                'exam' => 'Đề thi ma trận hiện chưa hỗ trợ xóa trực tiếp để bảo vệ dữ liệu các mã đề.',
            ]);
        }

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
            'status' => [
                'required',
                'in:published,closed',
            ],
        ]);

        $newStatus = $validated['status'];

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

        if ($newStatus === 'published') {
            $hasQuestions = $exam->variants()->exists()
                ? $exam->variants()
                    ->whereHas('variantQuestions')
                    ->exists()
                : $exam->questions()->exists();

            if (!$hasQuestions) {
                throw ValidationException::withMessages([
                    'status' => 'Đề thi phải có ít nhất một câu hỏi trước khi xuất bản.',
                ]);
            }

            if (
                $exam->status === 'draft'
                && $exam->attempts()->exists()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Đề thi đã phát sinh lượt thi nên không thể xuất bản từ trạng thái bản nháp.',
                ]);
            }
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
     * Tìm đề thuộc giảng viên hiện tại.
     */
    private function findOwnedExam($id): Exam
    {
        return Exam::where('created_by', Auth::id())
            ->findOrFail($id);
    }

    /**
     * Kiểm tra đề có được phép chỉnh sửa hoặc xóa hay không.
     *
     * Chỉ đề nháp chưa có lượt thi mới được chỉnh sửa hoặc xóa.
     */
    private function ensureEditableExam(Exam $exam): void
    {
        if ($exam->status !== 'draft') {
            throw ValidationException::withMessages([
                'exam' => 'Chỉ có thể chỉnh sửa hoặc xóa đề thi đang ở trạng thái bản nháp.',
            ]);
        }

        if ($exam->attempts()->exists()) {
            throw ValidationException::withMessages([
                'exam' => 'Đề thi đã phát sinh lượt thi nên không thể chỉnh sửa hoặc xóa để bảo đảm tính toàn vẹn dữ liệu.',
            ]);
        }
    }

    /**
     * Validate đề thủ công.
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
     * Kiểm tra môn học đã được duyệt cho giảng viên.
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
     * Kiểm tra câu hỏi thuộc môn học và đang hoạt động.
     */
    private function ensureValidQuestions(
        array $questions,
        int $subjectId
    ): void {
        $questionIds = collect($questions)
            ->pluck('id');

        $validQuestionCount = Question::query()
            ->whereIn('id', $questionIds)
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
     * Gắn câu hỏi vào đề thủ công và phân bổ tổng 10 điểm.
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

        $totalUnits = 10_000_000;

        $baseUnits = intdiv(
            $totalUnits,
            $totalQuestions
        );

        foreach ($questions as $index => $question) {
            $scoreUnits = $index === $totalQuestions - 1
                ? $totalUnits - ($baseUnits * ($totalQuestions - 1))
                : $baseUnits;

            $exam->examQuestions()->create([
                'question_id' => $question['id'],
                'position' => $index + 1,
                'score' => number_format(
                    $scoreUnits / 1_000_000,
                    6,
                    '.',
                    ''
                ),
            ]);
        }
    }
}
