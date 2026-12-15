<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptAnswer;
use App\Models\ExamAttemptEvent;
use App\Models\ExamQuestion;
use App\Models\ExamVariantQuestion;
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
                'variants' => function ($query) {
                    $query->orderBy('position')
                        ->withCount('variantQuestions');
                },
            ])
            ->withCount('questions')
            ->where('status', 'published')
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $exams->getCollection()->transform(function ($exam) {
            if ($exam->variants->isNotEmpty()) {
                $firstVariant = $exam->variants->first();

                $exam->setAttribute(
                    'questions_count',
                    (int) $firstVariant->variant_questions_count
                );
            }

            $exam->unsetRelation('variants');

            return $exam;
        });

        return Inertia::render('Student/Exams/Index', [
            'exams' => $exams,
        ]);
    }

    /**
     * Lịch sử các lần thi của sinh viên.
     */
    public function history(Request $request)
    {
        $attempts = ExamAttempt::query()
            ->with([
                'exam.subject:id,name,code',
                'exam.creator:id,name',
                'exam.examQuestions:id,exam_id',
                'variant.variantQuestions:id,exam_variant_id,question_id',
                'answers:id,exam_attempt_id,question_id,selected_option_ids,is_correct',
            ])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['submitted', 'expired'])
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString()
            ->through(function ($attempt) {
                $totalQuestions = $attempt->variant_id
                    ? ($attempt->variant?->variantQuestions->count() ?? 0)
                    : $attempt->exam->examQuestions->count();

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
                    'submission_reason' => $attempt->submission_reason,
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

                    'variant_code' => $attempt->variant?->code,

                    'statistics' => [
                        'total_questions' => $totalQuestions,
                        'correct_count' => $correctCount,
                        'incorrect_count' => max(
                            0,
                            $answeredCount - $correctCount
                        ),
                        'unanswered_count' => max(
                            0,
                            $totalQuestions - $answeredCount
                        ),
                    ],
                ];
            });

        return Inertia::render('Student/Exams/History', [
            'attempts' => $attempts,
        ]);
    }

    /**
     * Chi tiết đề thi.
     */
    public function show($id)
    {
        $exam = Exam::query()
            ->with([
                'subject:id,name,code',
                'creator:id,name',
                'variants' => function ($query) {
                    $query->orderBy('position')
                        ->withCount('variantQuestions');
                },
            ])
            ->withCount('questions')
            ->where('status', 'published')
            ->findOrFail($id);

        $questionsCount = (int) $exam->questions_count;

        if ($exam->variants->isNotEmpty()) {
            $questionsCount = (int) $exam->variants
                ->first()
                ->variant_questions_count;
        }

        return Inertia::render('Student/Exams/Show', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'description' => $exam->description,
                'duration_minutes' => $exam->duration_minutes,
                'total_score' => $exam->total_score,
                'questions_count' => $questionsCount,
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

            $variants = $exam->variants()
                ->orderBy('position')
                ->get();

            if ($variants->isNotEmpty()) {
                $hasQuestions = ExamVariantQuestion::query()
                    ->where('exam_variant_id', $variants->first()->id)
                    ->exists();
            } else {
                $hasQuestions = $exam->examQuestions()->exists();
            }

            if (!$hasQuestions) {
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

                $this->finalizeAttempt($existingAttempt->id, true);
            }

            $startedAt = now();

            $variant = $variants->isNotEmpty()
                ? $variants->random()
                : null;

            return ExamAttempt::create([
                'exam_id' => $exam->id,
                'variant_id' => $variant?->id,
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
                'variant.variantQuestions.question.options:id,question_id,content,position',
                'variant.variantQuestions.optionOrders.questionOption',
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

        if ($examAttempt->expires_at->isPast()) {
            $this->finalizeAttempt($examAttempt->id, true);

            return redirect()
                ->route('student.attempts.result', $examAttempt->id)
                ->with('success', 'Bài thi đã được tự động nộp.');
        }

        $entries = $this->getQuestionEntries($examAttempt);

        $questions = $entries
            ->map(function ($entry) {
                $question = $entry['question'];
                $optionOrders = $entry['option_orders'];

                if ($optionOrders->isNotEmpty()) {
                    $options = $optionOrders
                        ->map(fn ($item) => $item->questionOption)
                        ->filter()
                        ->map(function ($option, $index) {
                            return [
                                'id' => $option->id,
                                'content' => $option->content,
                                'position' => $index + 1,
                            ];
                        })
                        ->values();
                } else {
                    $options = $question->options
                        ->sortBy('position')
                        ->map(function ($option) {
                            return [
                                'id' => $option->id,
                                'content' => $option->content,
                                'position' => $option->position,
                            ];
                        })
                        ->values();
                }

                return [
                    'id' => $question->id,
                    'content' => $question->content,
                    'type' => $question->type,
                    'position' => $entry['position'],
                    'options' => $options,
                ];
            })
            ->values();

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
                'variant_code' => $examAttempt->variant?->code,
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
            'question_id' => [
                'required',
                'integer',
                'exists:questions,id',
            ],
            'selected_option_ids' => [
                'present',
                'array',
            ],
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

            $questionId = (int) $validated['question_id'];

            if ($examAttempt->variant_id) {
                $variantQuestion = ExamVariantQuestion::query()
                    ->with('question')
                    ->where('exam_variant_id', $examAttempt->variant_id)
                    ->where('question_id', $questionId)
                    ->first();

                $question = $variantQuestion?->question;
            } else {
                $examQuestion = ExamQuestion::query()
                    ->with('question')
                    ->where('exam_id', $examAttempt->exam_id)
                    ->where('question_id', $questionId)
                    ->first();

                $question = $examQuestion?->question;
            }

            if (!$question) {
                throw ValidationException::withMessages([
                    'question_id' => 'Câu hỏi không thuộc đề thi này.',
                ]);
            }

            $selectedIds = array_map(
                'intval',
                $validated['selected_option_ids']
            );

            $validOptionCount = DB::table('question_options')
                ->where('question_id', $questionId)
                ->whereIn('id', $selectedIds)
                ->count();

            if ($validOptionCount !== count($selectedIds)) {
                throw ValidationException::withMessages([
                    'selected_option_ids' => 'Có phương án không thuộc câu hỏi.',
                ]);
            }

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
     * Ghi nhận sự kiện trong quá trình sinh viên làm bài.
     *
     * Các loại sự kiện được chấp nhận:
     * - tab_hidden
     * - tab_visible
     * - fullscreen_exit
     */
    public function storeEvent(Request $request, $attempt)
    {
        $validated = $request->validate([
            'event_type' => [
                'required',
                'string',
                'in:tab_hidden,tab_visible,fullscreen_exit',
            ],
        ]);

        $event = DB::transaction(function () use ($validated, $attempt) {
            $examAttempt = ExamAttempt::query()
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->findOrFail($attempt);

            if ($examAttempt->status !== 'in_progress') {
                return false;
            }

            if ($examAttempt->expires_at->isPast()) {
                return false;
            }

            return ExamAttemptEvent::create([
                'exam_attempt_id' => $examAttempt->id,
                'event_type' => $validated['event_type'],
                'occurred_at' => now(),
                'metadata' => null,
            ]);
        });

        if (!$event) {
            return response()->json([
                'message' => 'Lượt thi đã kết thúc hoặc hết thời gian.',
            ], 422);
        }

        return response()->json([
            'message' => 'Đã ghi nhận sự kiện.',
            'event' => [
                'id' => $event->id,
                'event_type' => $event->event_type,
                'occurred_at' => $event->occurred_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Nộp bài và chuyển đến trang kết quả.
     */
    public function submit(Request $request, $attempt)
    {
        $validated = $request->validate([
            'submission_reason' => [
                'required',
                'string',
                'in:manual,tab_hidden,time_expired',
            ],
        ]);

        // Chỉ tiếp nhận tín hiệu rời tab từ trình duyệt.
        // Việc hết giờ sẽ do máy chủ tự xác định.
        $requestedReason = $validated['submission_reason'] === 'tab_hidden'
            ? 'tab_hidden'
            : null;

        $result = $this->finalizeAttempt(
            $attempt,
            false,
            $requestedReason
        );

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
                'variant.variantQuestions.question.options:id,question_id,content,is_correct,position',
                'variant.variantQuestions.optionOrders.questionOption',
                'answers',
            ])
            ->where('user_id', Auth::id())
            ->findOrFail($attempt);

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

        abort_unless(
            in_array($examAttempt->status, ['submitted', 'expired']),
            404
        );

        $correctCount = 0;
        $incorrectCount = 0;
        $unansweredCount = 0;

        $entries = $this->getQuestionEntries($examAttempt);

        $questions = $entries
            ->map(function ($entry) use (
                $examAttempt,
                &$correctCount,
                &$incorrectCount,
                &$unansweredCount
            ) {
                $question = $entry['question'];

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

                $optionOrders = $entry['option_orders'];

                if ($optionOrders->isNotEmpty()) {
                    $options = $optionOrders
                        ->map(fn ($item) => $item->questionOption)
                        ->filter()
                        ->map(function ($option, $index) {
                            return [
                                'id' => $option->id,
                                'content' => $option->content,
                                'position' => $index + 1,
                                'is_correct' => (bool) $option->is_correct,
                            ];
                        })
                        ->values();
                } else {
                    $options = $question->options
                        ->sortBy('position')
                        ->map(function ($option) {
                            return [
                                'id' => $option->id,
                                'content' => $option->content,
                                'position' => $option->position,
                                'is_correct' => (bool) $option->is_correct,
                            ];
                        })
                        ->values();
                }

                return [
                    'id' => $question->id,
                    'content' => $question->content,
                    'type' => $question->type,
                    'position' => $entry['position'],
                    'score' => (float) $entry['score'],
                    'score_awarded' => (float) ($answer?->score_awarded ?? 0),
                    'is_correct' => $isCorrect,
                    'is_unanswered' => $isUnanswered,
                    'selected_option_ids' => $selectedIds,
                    'options' => $options,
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
                'submission_reason' => $examAttempt->submission_reason,
                'score' => $score,
                'variant_code' => $examAttempt->variant?->code,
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
     * Lấy danh sách câu hỏi theo đúng thứ tự mã đề.
     */
    private function getQuestionEntries(ExamAttempt $examAttempt)
    {
        if ($examAttempt->variant_id) {
            $variant = $examAttempt->variant;

            if (!$variant) {
                abort(422, 'Không tìm thấy mã đề của lượt thi.');
            }

            $variantQuestions = $variant->variantQuestions()
                ->with([
                    'question.options',
                    'optionOrders.questionOption',
                ])
                ->orderBy('position')
                ->get();

            return $variantQuestions->map(function ($item) {
                return [
                    'question' => $item->question,
                    'position' => $item->position,
                    'score' => $item->score,
                    'option_orders' => $item->optionOrders,
                ];
            });
        }

        return $examAttempt->exam->examQuestions()
            ->with('question.options')
            ->orderBy('position')
            ->get()
            ->map(function ($item) {
                return [
                    'question' => $item->question,
                    'position' => $item->position,
                    'score' => $item->score,
                    'option_orders' => collect(),
                ];
            });
    }

    /**
     * Tính điểm một câu hỏi.
     */
    private function calculateQuestionScore(
        $question,
        array $selectedIds,
        float $maxScore
    ) {
        $correctIds = $question->options
            ->where('is_correct', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $selectedIds = array_values(array_unique(array_map(
            'intval',
            $selectedIds
        )));

        sort($selectedIds);
        sort($correctIds);

        $isCorrect = count($correctIds) > 0
            && $selectedIds === $correctIds;

        if ($question->type === 'single_choice') {
            return [
                'is_correct' => $isCorrect,
                'score_awarded' => $isCorrect ? $maxScore : 0,
            ];
        }

        $numberOfCorrectOptions = count($correctIds);

        if ($numberOfCorrectOptions === 0) {
            return [
                'is_correct' => false,
                'score_awarded' => 0,
            ];
        }

        $correctSelected = count(array_intersect(
            $selectedIds,
            $correctIds
        ));

        $wrongSelected = count(array_diff(
            $selectedIds,
            $correctIds
        ));

        $rawScore = (
            ($correctSelected - 0.5 * $wrongSelected)
            / $numberOfCorrectOptions
        ) * $maxScore;

        $scoreAwarded = max(
            0,
            min($maxScore, $rawScore)
        );

        return [
            'is_correct' => $isCorrect,
            'score_awarded' => round($scoreAwarded, 6),
        ];
    }

    /**
     * Chốt lượt thi và tính điểm.
     *
     * submission_reason:
     * - manual: Sinh viên chủ động nộp bài.
     * - tab_hidden: Trình duyệt gửi tín hiệu rời tab.
     * - time_expired: Máy chủ xác định lượt thi đã hết giờ.
     */
    private function finalizeAttempt(
        $attemptId,
        $forceExpired = false,
        ?string $requestedReason = null
    ) {
        return DB::transaction(function () use (
            $attemptId,
            $forceExpired,
            $requestedReason
        ) {
            $examAttempt = ExamAttempt::query()
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->findOrFail($attemptId);

            if ($examAttempt->status !== 'in_progress') {
                return [
                    'exam_id' => $examAttempt->exam_id,
                    'message' => 'Lượt thi này đã được kết thúc trước đó.',
                ];
            }

            // Máy chủ tự xác định trạng thái hết giờ.
            $isExpired = $forceExpired
                || $examAttempt->expires_at->isPast();

            // Không tin giá trị time_expired do trình duyệt gửi lên.
            $submissionReason = $isExpired
                ? 'time_expired'
                : (
                    $requestedReason === 'tab_hidden'
                        ? 'tab_hidden'
                        : 'manual'
                );

            $entries = $this->getQuestionEntries($examAttempt);

            $totalScore = 0;

            foreach ($entries as $entry) {
                $question = $entry['question'];
                $maxScore = (float) $entry['score'];

                $answer = ExamAttemptAnswer::query()
                    ->where('exam_attempt_id', $examAttempt->id)
                    ->where('question_id', $question->id)
                    ->first();

                $selectedIds = array_map(
                    'intval',
                    $answer?->selected_option_ids ?? []
                );

                $result = $this->calculateQuestionScore(
                    $question,
                    $selectedIds,
                    $maxScore
                );

                $scoreAwarded = (float) $result['score_awarded'];

                $totalScore += $scoreAwarded;

                ExamAttemptAnswer::query()->updateOrCreate(
                    [
                        'exam_attempt_id' => $examAttempt->id,
                        'question_id' => $question->id,
                    ],
                    [
                        'selected_option_ids' => $selectedIds,
                        'is_correct' => $result['is_correct'],
                        'score_awarded' => $scoreAwarded,
                    ]
                );
            }

            $examAttempt->update([
                'status' => $isExpired ? 'expired' : 'submitted',
                'submission_reason' => $submissionReason,
                'submitted_at' => now(),
                'score' => round($totalScore, 2),
            ]);

            return [
                'exam_id' => $examAttempt->exam_id,
                'message' => $isExpired
                    ? 'Bài thi đã được tự động nộp và chấm điểm. Điểm của bạn: '
                        . number_format($totalScore, 2)
                    : (
                        $submissionReason === 'tab_hidden'
                            ? 'Bài thi đã được tự động nộp do rời khỏi tab thi. Điểm của bạn: '
                                . number_format($totalScore, 2)
                            : 'Nộp bài thành công. Điểm của bạn: '
                                . number_format($totalScore, 2)
                    ),
            ];
        });
    }
}
