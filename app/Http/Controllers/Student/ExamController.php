<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptAnswer;
use App\Models\ExamQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ExamController extends Controller
{
    /**
     * Danh sách đề thi đã xuất bản dành cho sinh viên.
     */
    public function index(Request $request)
    {
        $exams = Exam::query()
            ->with([
                'subject:id,name,code',
                'creator:id,name',
            ])
            ->withCount('questions')
            ->where('status', 'published')
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('Student/Exams/Index', [
            'exams' => $exams,
        ]);
    }

    /**
     * Lịch sử các lần thi của sinh viên đang đăng nhập.
     */
    public function history(Request $request)
    {
        $attempts = ExamAttempt::query()
            ->with([
                'exam.subject:id,name,code',
                'exam.creator:id,name',
                'exam.examQuestions:id,exam_id',
                'answers:id,exam_attempt_id,question_id,selected_option_ids,is_correct',
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['submitted', 'expired'])
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString()
            ->through(function ($attempt) {
                $totalQuestions = $attempt->exam->examQuestions->count();

                $correctCount = $attempt->answers
                    ->where('is_correct', true)
                    ->count();

                $answeredCount = $attempt->answers
                    ->filter(function ($answer) {
                        return count($answer->selected_option_ids ?? []) > 0;
                    })
                    ->count();

                return [
                    'id' => $attempt->id,
                    'status' => $attempt->status,
                    'score' => (float) $attempt->score,
                    'started_at' => $attempt->started_at?->toIso8601String(),
                    'submitted_at' => $attempt->submitted_at?->toIso8601String(),

                    'exam' => [
                        'id' => $attempt->exam->id,
                        'title' => $attempt->exam->title,
                        'total_score' => (float) $attempt->exam->total_score,
                        'duration_minutes' => $attempt->exam->duration_minutes,
                        'subject' => $attempt->exam->subject,
                        'creator' => $attempt->exam->creator,
                    ],

                    'statistics' => [
                        'total_questions' => $totalQuestions,
                        'correct_count' => $correctCount,
                        'incorrect_count' => max(0, $answeredCount - $correctCount),
                        'unanswered_count' => max(0, $totalQuestions - $answeredCount),
                    ],
                ];
            });

        return Inertia::render('Student/Exams/History', [
            'attempts' => $attempts,
        ]);
    }

    /**
     * Chi tiết đề thi dành cho sinh viên.
     */
    public function show($id)
    {
        $exam = Exam::query()
            ->with([
                'subject:id,name,code',
                'creator:id,name',
            ])
            ->withCount('questions')
            ->where('status', 'published')
            ->findOrFail($id);

        return Inertia::render('Student/Exams/Show', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'description' => $exam->description,
                'duration_minutes' => $exam->duration_minutes,
                'total_score' => $exam->total_score,
                'questions_count' => $exam->questions_count,
                'created_at' => $exam->created_at,
                'subject' => $exam->subject,
                'creator' => $exam->creator,
            ],
        ]);
    }

    /**
     * Bắt đầu làm bài thi.
     */
    public function start($id)
    {
        $attempt = DB::transaction(function () use ($id) {
            $exam = Exam::query()
                ->where('status', 'published')
                ->lockForUpdate()
                ->findOrFail($id);

            if (!$exam->questions()->exists()) {
                abort(422, 'Đề thi hiện chưa có câu hỏi.');
            }

            $existingAttempt = ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->where('user_id', Auth::id())
                ->where('status', 'in_progress')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($existingAttempt) {
                if ($existingAttempt->expires_at->isFuture()) {
                    return $existingAttempt;
                }

                // Tự động chốt và chấm điểm lượt thi đã hết giờ.
                $this->finalizeAttempt($existingAttempt->id, true);
            }

            $startedAt = now();

            return ExamAttempt::create([
                'exam_id' => $exam->id,
                'user_id' => Auth::id(),
                'started_at' => $startedAt,
                'expires_at' => $startedAt->copy()->addMinutes(
                    $exam->duration_minutes
                ),
                'status' => 'in_progress',
            ]);
        });

        return redirect()->route(
            'student.attempts.show',
            $attempt->id
        );
    }

    /**
     * Hiển thị trang làm bài thi.
     */
    public function attempt($attempt)
    {
        $examAttempt = ExamAttempt::query()
            ->with([
                'exam.subject:id,name,code',
                'exam.examQuestions.question.options:id,question_id,content,position',
                'answers',
            ])
            ->where('user_id', Auth::id())
            ->findOrFail($attempt);

        if ($examAttempt->status !== 'in_progress') {
            return redirect()->route(
                'student.attempts.result',
                $examAttempt->id
            );
        }

        // Nếu đã hết giờ thì tự động nộp và chấm điểm.
        if ($examAttempt->expires_at->isPast()) {
            $this->finalizeAttempt($examAttempt->id, true);

            return redirect()
                ->route('student.attempts.result', $examAttempt->id)
                ->with('success', 'Bài thi đã được tự động nộp.');
        }

        $questions = $examAttempt->exam->examQuestions
            ->map(function ($examQuestion) {
                $question = $examQuestion->question;

                return [
                    'id' => $question->id,
                    'content' => $question->content,
                    'type' => $question->type,
                    'position' => $examQuestion->position,
                    'options' => $question->options
                        ->map(function ($option) {
                            return [
                                'id' => $option->id,
                                'content' => $option->content,
                                'position' => $option->position,
                            ];
                        })
                        ->values(),
                ];
            })
            ->values();

        // Khôi phục đáp án đã lưu khi sinh viên tải lại trang.
        $answers = $examAttempt->answers
            ->map(function ($answer) {
                return [
                    'question_id' => $answer->question_id,
                    'selected_option_ids' =>
                        $answer->selected_option_ids ?? [],
                ];
            })
            ->values();

        return Inertia::render('Student/Exams/Attempt', [
            'attempt' => [
                'id' => $examAttempt->id,
                'started_at' => $examAttempt->started_at->toIso8601String(),
                'expires_at' => $examAttempt->expires_at->toIso8601String(),
                'server_now' => now()->toIso8601String(),
                'status' => $examAttempt->status,
            ],

            'exam' => [
                'id' => $examAttempt->exam->id,
                'title' => $examAttempt->exam->title,
                'duration_minutes' => $examAttempt->exam->duration_minutes,
                'subject' => $examAttempt->exam->subject,
            ],

            'questions' => $questions,
            'answers' => $answers,
        ]);
    }

    /**
     * Lưu đáp án của sinh viên.
     */
    public function saveAnswer(Request $request, $attempt)
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'selected_option_ids' => ['present', 'array'],
            'selected_option_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:question_options,id',
            ],
        ]);

        DB::transaction(function () use ($validated, $attempt) {
            $examAttempt = ExamAttempt::query()
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->findOrFail($attempt);

            if ($examAttempt->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'question_id' => 'Lượt thi đã kết thúc, không thể lưu đáp án.',
                ]);
            }

            if ($examAttempt->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'question_id' => 'Đã hết thời gian làm bài.',
                ]);
            }

            // Câu hỏi phải thuộc đề thi của lượt thi hiện tại.
            $examQuestion = ExamQuestion::query()
                ->where('exam_id', $examAttempt->exam_id)
                ->where('question_id', $validated['question_id'])
                ->first();

            if (!$examQuestion) {
                throw ValidationException::withMessages([
                    'question_id' => 'Câu hỏi không thuộc đề thi này.',
                ]);
            }

            $selectedIds = array_map(
                'intval',
                $validated['selected_option_ids']
            );

            // Kiểm tra tất cả phương án được chọn thuộc câu hỏi.
            $validOptionCount = DB::table('question_options')
                ->where('question_id', $validated['question_id'])
                ->whereIn('id', $selectedIds)
                ->count();

            if ($validOptionCount !== count($selectedIds)) {
                throw ValidationException::withMessages([
                    'selected_option_ids' => 'Có phương án không thuộc câu hỏi.',
                ]);
            }

            $question = $examQuestion->question;

            // Câu hỏi một lựa chọn chỉ được chọn tối đa một phương án.
            if (
                $question->type === 'single_choice'
                && count($selectedIds) > 1
            ) {
                throw ValidationException::withMessages([
                    'selected_option_ids' => 'Câu hỏi này chỉ được chọn một đáp án.',
                ]);
            }

            ExamAttemptAnswer::query()->updateOrCreate(
                [
                    'exam_attempt_id' => $examAttempt->id,
                    'question_id' => $question->id,
                ],
                [
                    'selected_option_ids' => $selectedIds,
                    'is_correct' => null,
                    'score_awarded' => 0,
                ]
            );
        });

        return back()->with('success', 'Đã lưu câu trả lời.');
    }

    /**
     * Nộp bài và chuyển đến trang kết quả.
     */
    public function submit($attempt)
    {
        $result = $this->finalizeAttempt($attempt);

        return redirect()
            ->route('student.attempts.result', $attempt)
            ->with('success', $result['message']);
    }

    /**
     * Hiển thị kết quả bài thi.
     */
    public function result($attempt)
    {
        $examAttempt = ExamAttempt::query()
            ->with([
                'exam.subject:id,name,code',
                'exam.creator:id,name',
                'exam.examQuestions.question.options:id,question_id,content,is_correct,position',
                'answers',
            ])
            ->where('user_id', Auth::id())
            ->findOrFail($attempt);

        // Không cho xem đáp án khi bài thi vẫn đang diễn ra.
        if ($examAttempt->status === 'in_progress') {
            if ($examAttempt->expires_at->isPast()) {
                $this->finalizeAttempt($examAttempt->id, true);

                return redirect()->route(
                    'student.attempts.result',
                    $examAttempt->id
                );
            }

            return redirect()->route(
                'student.attempts.show',
                $examAttempt->id
            );
        }

        // Chỉ chấp nhận lượt thi đã nộp hoặc hết giờ.
        abort_unless(
            in_array($examAttempt->status, ['submitted', 'expired']),
            404
        );

        $correctCount = 0;
        $incorrectCount = 0;
        $unansweredCount = 0;

        $questions = $examAttempt->exam->examQuestions
            ->sortBy('position')
            ->map(function ($examQuestion) use (
                $examAttempt,
                &$correctCount,
                &$incorrectCount,
                &$unansweredCount
            ) {
                $question = $examQuestion->question;

                $answer = $examAttempt->answers
                    ->firstWhere('question_id', $question->id);

                $selectedIds = array_map(
                    'intval',
                    $answer?->selected_option_ids ?? []
                );

                $isUnanswered = count($selectedIds) === 0;
                $isCorrect = (bool) ($answer?->is_correct ?? false);

                if ($isUnanswered) {
                    $unansweredCount++;
                } elseif ($isCorrect) {
                    $correctCount++;
                } else {
                    $incorrectCount++;
                }

                return [
                    'id' => $question->id,
                    'content' => $question->content,
                    'type' => $question->type,
                    'position' => $examQuestion->position,
                    'score' => (float) $examQuestion->score,
                    'score_awarded' => (float) ($answer?->score_awarded ?? 0),
                    'is_correct' => $isCorrect,
                    'is_unanswered' => $isUnanswered,
                    'selected_option_ids' => $selectedIds,

                    'options' => $question->options
                        ->sortBy('position')
                        ->map(function ($option) {
                            return [
                                'id' => $option->id,
                                'content' => $option->content,
                                'position' => $option->position,
                                'is_correct' => (bool) $option->is_correct,
                            ];
                        })
                        ->values(),

                    'explanation' => $question->explanation,
                ];
            })
            ->values();

        $totalQuestions = $questions->count();

        $totalScore = (float) $examAttempt->exam->total_score;
        $score = (float) $examAttempt->score;

        $percentage = $totalScore > 0
            ? round(($score / $totalScore) * 100, 1)
            : 0;

        $durationSeconds = $examAttempt->submitted_at
            ? (int) $examAttempt->started_at->diffInSeconds(
                $examAttempt->submitted_at
            )
            : 0;

        return Inertia::render('Student/Exams/Result', [
            'attempt' => [
                'id' => $examAttempt->id,
                'status' => $examAttempt->status,
                'score' => $score,
                'started_at' => $examAttempt->started_at->toIso8601String(),
                'submitted_at' => $examAttempt->submitted_at?->toIso8601String(),
                'duration_seconds' => $durationSeconds,
            ],

            'exam' => [
                'id' => $examAttempt->exam->id,
                'title' => $examAttempt->exam->title,
                'duration_minutes' => $examAttempt->exam->duration_minutes,
                'total_score' => $totalScore,
                'subject' => $examAttempt->exam->subject,
                'creator' => $examAttempt->exam->creator,
            ],

            'summary' => [
                'total_questions' => $totalQuestions,
                'correct_count' => $correctCount,
                'incorrect_count' => $incorrectCount,
                'unanswered_count' => $unansweredCount,
                'score' => $score,
                'total_score' => $totalScore,
                'percentage' => $percentage,
            ],

            'questions' => $questions,
        ]);
    }

    /**
     * Chốt lượt thi và tính điểm.
     *
     * $forceExpired = true: tự động nộp khi hết giờ.
     */
    private function finalizeAttempt($attemptId, $forceExpired = false)
    {
        return DB::transaction(function () use ($attemptId, $forceExpired) {
            $examAttempt = ExamAttempt::query()
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->findOrFail($attemptId);

            // Không chấm điểm lại nếu lượt thi đã kết thúc.
            if ($examAttempt->status !== 'in_progress') {
                return [
                    'exam_id' => $examAttempt->exam_id,
                    'message' => 'Lượt thi này đã được kết thúc trước đó.',
                ];
            }

            $isExpired = $forceExpired || $examAttempt->expires_at->isPast();

            $examAttempt->load([
                'exam.examQuestions.question.options',
                'answers',
            ]);

            $totalScore = 0;

            foreach ($examAttempt->exam->examQuestions as $examQuestion) {
                $question = $examQuestion->question;

                $answer = $examAttempt->answers
                    ->firstWhere('question_id', $question->id);

                $selectedIds = array_map(
                    'intval',
                    $answer?->selected_option_ids ?? []
                );

                $correctIds = $question->options
                    ->where('is_correct', true)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                sort($selectedIds);
                sort($correctIds);

                $isCorrect = count($correctIds) > 0
                    && $selectedIds === $correctIds;

                $scoreAwarded = $isCorrect
                    ? (float) $examQuestion->score
                    : 0;

                $totalScore += $scoreAwarded;

                ExamAttemptAnswer::query()->updateOrCreate(
                    [
                        'exam_attempt_id' => $examAttempt->id,
                        'question_id' => $question->id,
                    ],
                    [
                        'selected_option_ids' => $selectedIds,
                        'is_correct' => $isCorrect,
                        'score_awarded' => $scoreAwarded,
                    ]
                );
            }

            $examAttempt->update([
                'status' => $isExpired ? 'expired' : 'submitted',
                'submitted_at' => now(),
                'score' => round($totalScore, 2),
            ]);

            return [
                'exam_id' => $examAttempt->exam_id,
                'message' => $isExpired
                    ? 'Bài thi đã được tự động nộp và chấm điểm. Điểm của bạn: ' . number_format($totalScore, 2)
                    : 'Nộp bài thành công. Điểm của bạn: ' . number_format($totalScore, 2),
            ];
        });
    }
}
