<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ExamMonitoringController extends Controller
{
    /**
     * Theo dõi các lượt thi của một đề thi.
     */
    public function index($exam)
    {
        $exam = Exam::query()
            ->where('created_by', Auth::id())
            ->with('subject')
            ->findOrFail($exam);

        $attempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->with([
                'student:id,name,email',
                'variant:id,code',
                'answers:id,exam_attempt_id,question_id,selected_option_ids',
                'events' => function ($query) {
                    $query->reorder('occurred_at', 'desc');
                },
            ])
            ->orderByDesc('started_at')
            ->get()
            ->map(function ($attempt) {
                $events = $attempt->events->map(function ($event) {
                    $labels = [
                        'tab_hidden' => 'Chuyển khỏi trang thi',
                        'tab_visible' => 'Quay lại trang thi',
                        'fullscreen_exit' => 'Thoát chế độ toàn màn hình',
                    ];

                    return [
                        'id' => $event->id,
                        'event_type' => $event->event_type,
                        'label' => $labels[$event->event_type]
                            ?? 'Sự kiện không xác định',
                        'occurred_at' => $event->occurred_at,
                        'metadata' => $event->metadata,
                    ];
                });

                $submissionReasons = [
                    'manual' => 'Sinh viên chủ động nộp bài',
                    'tab_hidden' => 'Tự động nộp do rời tab thi',
                    'time_expired' => 'Tự động nộp do hết giờ',
                ];

                $submissionReason = $attempt->submission_reason;

                $answeredCount = $attempt->answers
                    ->filter(function ($answer) {
                        $selected = $answer->selected_option_ids;

                        if (is_string($selected)) {
                            $selected = json_decode($selected, true);
                        }

                        return is_array($selected) && count($selected) > 0;
                    })
                    ->count();

                return [
                    'id' => $attempt->id,

                    'student' => [
                        'name' => $attempt->student?->name ?? 'Không xác định',
                        'email' => $attempt->student?->email ?? '',
                    ],

                    'variant_code' => $attempt->variant?->code ?? '—',

                    'status' => $attempt->status,

                    'started_at' => $attempt->started_at,
                    'submitted_at' => $attempt->submitted_at,

                    'score' => $attempt->score,

                    'submission_reason' => $submissionReason,

                    'submission_reason_label' => $submissionReasons[$submissionReason]
                        ?? 'Không có thông tin lý do nộp bài',

                    'auto_submitted' => in_array(
                        $submissionReason,
                        ['tab_hidden', 'time_expired'],
                        true
                    ),

                    'answered_count' => $answeredCount,

                    'event_count' => $events->count(),
                    'events' => $events,
                ];
            });

        return Inertia::render('Teacher/Exams/Monitoring', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'subject' => $exam->subject?->name,
                'status' => $exam->status,
            ],

            'attempts' => $attempts,

            'summary' => [
                'total' => $attempts->count(),

                'in_progress' => $attempts
                    ->where('status', 'in_progress')
                    ->count(),

                'submitted' => $attempts
                    ->where('status', 'submitted')
                    ->count(),

                'expired' => $attempts
                    ->where('status', 'expired')
                    ->count(),

                'events' => $attempts->sum('event_count'),

                'auto_submitted' => $attempts
                    ->where('auto_submitted', true)
                    ->count(),

                'tab_hidden_submissions' => $attempts
                    ->where('submission_reason', 'tab_hidden')
                    ->count(),

                'time_expired_submissions' => $attempts
                    ->where('submission_reason', 'time_expired')
                    ->count(),
            ],
        ]);
    }
}
