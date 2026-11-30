<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Chapter;
use App\Models\BloomLevel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class QuestionController extends Controller
{
    /**
     * Lấy danh sách môn học đã được Admin duyệt cho giảng viên.
     */
    private function approvedSubjectIds()
    {
        return DB::table('subject_teacher')
            ->where('user_id', Auth::id())
            ->where('status', 'approved')
            ->select('subject_id');
    }

    /**
     * Kiểm tra quyền truy cập câu hỏi theo môn học.
     */
    private function ensureQuestionAccess(Question $question): void
    {
        $hasAccess = DB::table('subject_teacher')
            ->where('user_id', Auth::id())
            ->where('subject_id', $question->subject_id)
            ->where('status', 'approved')
            ->exists();

        abort_unless(
            $hasAccess,
            403,
            'Bạn không có quyền quản lý câu hỏi của môn học này.'
        );
    }

    /**
     * Chuẩn hóa nội dung câu hỏi để so sánh trùng lặp.
     */
    private function normalizeQuestionContent(string $content): string
    {
        $content = html_entity_decode(
            $content,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        $content = mb_strtolower(trim($content), 'UTF-8');
        $content = preg_replace('/\s+/u', ' ', $content);

        return trim($content);
    }

    /**
     * Kiểm tra câu hỏi đã tồn tại trong cùng môn học và chương chưa.
     * Khi cập nhật, bỏ qua chính câu hỏi đang được chỉnh sửa.
     */
    private function validateDuplicateQuestion(
        array $validated,
        ?int $ignoreQuestionId = null
    ): void {
        $normalizedContent = $this->normalizeQuestionContent(
            $validated['content']
        );

        $existingQuestions = Question::query()
            ->where('subject_id', $validated['subject_id'])
            ->where('chapter_id', $validated['chapter_id'])
            ->when(
                $ignoreQuestionId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreQuestionId)
            )
            ->get(['id', 'content']);

        foreach ($existingQuestions as $existingQuestion) {
            if (
                $this->normalizeQuestionContent($existingQuestion->content)
                === $normalizedContent
            ) {
                throw ValidationException::withMessages([
                    'content' => 'Câu hỏi này đã tồn tại trong ngân hàng câu hỏi của chương. Vui lòng kiểm tra lại nội dung.',
                ]);
            }
        }
    }

    /**
     * Danh sách câu hỏi.
     */
    public function index()
    {
        $approvedSubjectIds = $this->approvedSubjectIds();

        $questions = Question::with([
            'subject',
            'chapter',
            'bloomLevel',
            'options',
        ])
            ->whereIn('subject_id', $approvedSubjectIds)
            ->latest()
            ->paginate(10);

        return inertia('Teacher/Questions/Index', [
            'questions' => $questions,
            'flash' => [
                'success' => session('success'),
            ],
        ]);
    }

    /**
     * Form thêm câu hỏi.
     */
    public function create()
    {
        $approvedSubjectIds = $this->approvedSubjectIds();

        return inertia('Teacher/Questions/Create', [
            'subjects' => Subject::where('is_active', true)
                ->whereIn('id', $approvedSubjectIds)
                ->orderBy('name')
                ->get(),

            'chapters' => Chapter::where('is_active', true)
                ->whereIn('subject_id', $approvedSubjectIds)
                ->orderBy('order')
                ->get(),

            'bloomLevels' => BloomLevel::orderBy('level')->get(),
        ]);
    }

    /**
     * Lưu câu hỏi mới.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject_id' => [
                'required',
                'integer',
                Rule::exists('subject_teacher', 'subject_id')
                    ->where(fn ($query) => $query
                        ->where('user_id', Auth::id())
                        ->where('status', 'approved')),
            ],
            'chapter_id' => [
                'required',
                'integer',
                'exists:chapters,id',
            ],
            'bloom_level_id' => [
                'required',
                'integer',
                'exists:bloom_levels,id',
            ],
            'content' => [
                'required',
                'string',
            ],
            'type' => [
                'required',
                Rule::in([
                    'single_choice',
                    'multiple_choice',
                ]),
            ],
            'explanation' => [
                'nullable',
                'string',
            ],
            'options' => [
                'required',
                'array',
                'min:2',
            ],
            'options.*.content' => [
                'required',
                'string',
            ],
            'options.*.is_correct' => [
                'required',
                'boolean',
            ],
        ], [
            'subject_id.required' => 'Vui lòng chọn môn học.',
            'subject_id.exists' => 'Môn học chưa được Admin phê duyệt cho bạn.',
            'chapter_id.required' => 'Vui lòng chọn chương.',
            'bloom_level_id.required' => 'Vui lòng chọn mức độ Bloom.',
            'content.required' => 'Vui lòng nhập nội dung câu hỏi.',
            'type.required' => 'Vui lòng chọn loại câu hỏi.',
            'options.required' => 'Vui lòng nhập các phương án.',
            'options.min' => 'Câu hỏi phải có ít nhất 2 phương án.',
            'options.*.content.required' => 'Nội dung phương án không được để trống.',
        ]);

        $this->validateQuestionData($validated);

        // Kiểm tra câu hỏi trùng trước khi lưu.
        $this->validateDuplicateQuestion($validated);

        DB::transaction(function () use ($validated, $request) {
            $question = Question::create([
                'subject_id' => $validated['subject_id'],
                'chapter_id' => $validated['chapter_id'],
                'bloom_level_id' => $validated['bloom_level_id'],
                'created_by' => $request->user()->id,
                'content' => $validated['content'],
                'type' => $validated['type'],
                'explanation' => $validated['explanation'] ?? null,
                'status' => 'active',
            ]);

            $this->saveOptions($question, $validated['options']);
        });

        return redirect()
            ->route('teacher.questions.index')
            ->with('success', 'Thêm câu hỏi thành công.');
    }

    /**
     * Form sửa câu hỏi.
     */
    public function edit(Question $question)
    {
        $this->ensureQuestionAccess($question);

        $approvedSubjectIds = $this->approvedSubjectIds();

        $question->load('options');

        return inertia('Teacher/Questions/Edit', [
            'question' => $question,

            'subjects' => Subject::where('is_active', true)
                ->whereIn('id', $approvedSubjectIds)
                ->orderBy('name')
                ->get(),

            'chapters' => Chapter::where('is_active', true)
                ->whereIn('subject_id', $approvedSubjectIds)
                ->orderBy('order')
                ->get(),

            'bloomLevels' => BloomLevel::orderBy('level')->get(),
        ]);
    }

    /**
     * Cập nhật câu hỏi.
     */
    public function update(Request $request, Question $question)
    {
        $this->ensureQuestionAccess($question);

        $validated = $request->validate([
            'subject_id' => [
                'required',
                'integer',
                Rule::exists('subject_teacher', 'subject_id')
                    ->where(fn ($query) => $query
                        ->where('user_id', Auth::id())
                        ->where('status', 'approved')),
            ],
            'chapter_id' => [
                'required',
                'integer',
                'exists:chapters,id',
            ],
            'bloom_level_id' => [
                'required',
                'integer',
                'exists:bloom_levels,id',
            ],
            'content' => [
                'required',
                'string',
            ],
            'type' => [
                'required',
                Rule::in([
                    'single_choice',
                    'multiple_choice',
                ]),
            ],
            'explanation' => [
                'nullable',
                'string',
            ],
            'options' => [
                'required',
                'array',
                'min:2',
            ],
            'options.*.content' => [
                'required',
                'string',
            ],
            'options.*.is_correct' => [
                'required',
                'boolean',
            ],
        ], [
            'subject_id.required' => 'Vui lòng chọn môn học.',
            'subject_id.exists' => 'Môn học chưa được Admin phê duyệt cho bạn.',
            'chapter_id.required' => 'Vui lòng chọn chương.',
            'bloom_level_id.required' => 'Vui lòng chọn mức độ Bloom.',
            'content.required' => 'Vui lòng nhập nội dung câu hỏi.',
            'type.required' => 'Vui lòng chọn loại câu hỏi.',
            'options.required' => 'Vui lòng nhập các phương án.',
            'options.min' => 'Câu hỏi phải có ít nhất 2 phương án.',
            'options.*.content.required' => 'Nội dung phương án không được để trống.',
        ]);

        $this->validateQuestionData($validated);

        // Kiểm tra trùng nhưng bỏ qua chính câu hỏi đang sửa.
        $this->validateDuplicateQuestion(
            $validated,
            (int) $question->id
        );

        DB::transaction(function () use ($validated, $question) {
            $question->update([
                'subject_id' => $validated['subject_id'],
                'chapter_id' => $validated['chapter_id'],
                'bloom_level_id' => $validated['bloom_level_id'],
                'content' => $validated['content'],
                'type' => $validated['type'],
                'explanation' => $validated['explanation'] ?? null,
            ]);

            $question->options()->delete();

            $this->saveOptions($question, $validated['options']);
        });

        return redirect()
            ->route('teacher.questions.index')
            ->with('success', 'Cập nhật câu hỏi thành công.');
    }

    /**
     * Kiểm tra môn học, chương và đáp án đúng.
     */
    private function validateQuestionData(array $validated): void
    {
        $chapterExists = Chapter::where('id', $validated['chapter_id'])
            ->where('subject_id', $validated['subject_id'])
            ->exists();

        if (!$chapterExists) {
            throw ValidationException::withMessages([
                'chapter_id' => 'Chương không thuộc môn học đã chọn.',
            ]);
        }

        $correctCount = collect($validated['options'])
            ->filter(fn ($option) => filter_var(
                $option['is_correct'],
                FILTER_VALIDATE_BOOLEAN
            ))
            ->count();

        if ($validated['type'] === 'single_choice' && $correctCount !== 1) {
            throw ValidationException::withMessages([
                'options' => 'Câu hỏi một đáp án phải có chính xác 1 đáp án đúng.',
            ]);
        }

        if ($validated['type'] === 'multiple_choice' && $correctCount < 1) {
            throw ValidationException::withMessages([
                'options' => 'Câu hỏi nhiều đáp án phải có ít nhất 1 đáp án đúng.',
            ]);
        }
    }

    /**
     * Lưu danh sách phương án và thứ tự.
     */
    private function saveOptions(Question $question, array $options): void
    {
        foreach (array_values($options) as $index => $option) {
            $question->options()->create([
                'content' => $option['content'],
                'is_correct' => filter_var(
                    $option['is_correct'],
                    FILTER_VALIDATE_BOOLEAN
                ),
                'position' => $index + 1,
            ]);
        }
    }

    /**
     * Xóa câu hỏi.
     */
    public function destroy(Question $question)
    {
        $this->ensureQuestionAccess($question);

        $question->delete();

        return redirect()
            ->route('teacher.questions.index')
            ->with('success', 'Xóa câu hỏi thành công.');
    }
}
