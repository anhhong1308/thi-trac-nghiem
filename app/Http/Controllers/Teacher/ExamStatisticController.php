<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Throwable;

class ExamStatisticController extends Controller
{
    /**
     * Số lượt trả lời tối thiểu để đánh giá độ khó câu hỏi.
     */
    private const MIN_ATTEMPTS_FOR_DIFFICULTY_LABEL = 30;

    /**
     * Múi giờ dùng để hiển thị ngày giờ.
     */
    private function displayTimezone(): string
    {
        return config('app.timezone') ?: 'Asia/Ho_Chi_Minh';
    }

    /**
     * Lấy đề thi và kiểm tra quyền sở hữu.
     */
    private function findOwnedExam($exam): Exam
    {
        return Exam::query()
            ->with([
                'subject:id,name,code',
                'examQuestions.question.chapter:id,name',
                'examQuestions.question.bloomLevel:id,name',
                'variants.variantQuestions.question.chapter:id,name',
                'variants.variantQuestions.question.bloomLevel:id,name',
            ])
            ->where('id', $exam)
            ->where('created_by', Auth::id())
            ->firstOrFail();
    }

    /**
     * Làm sạch output buffer có thể xóa.
     */
    private function clearOutputBuffers(): void
    {
        while (ob_get_level() > 0) {
            $status = ob_get_status();
            $flags = $status['flags'] ?? 0;

            if (($flags & PHP_OUTPUT_HANDLER_CLEANABLE) === 0) {
                break;
            }

            if (($flags & PHP_OUTPUT_HANDLER_REMOVABLE) !== 0) {
                if (!@ob_end_clean()) {
                    break;
                }

                continue;
            }

            @ob_clean();
            break;
        }
    }

    /**
     * Tính thời gian làm bài của một lượt thi.
     *
     * Lượt nộp bình thường: started_at -> submitted_at.
     * Lượt hết giờ: started_at -> expires_at.
     */
    private function calculateDurationSeconds(ExamAttempt $attempt): ?int
    {
        $startedAt = $attempt->started_at;

        if (!$startedAt) {
            return null;
        }

        $endedAt = null;

        if ($attempt->status === 'expired' && $attempt->expires_at) {
            $endedAt = $attempt->expires_at;
        } elseif ($attempt->submitted_at) {
            $endedAt = $attempt->submitted_at;
        }

        if (!$endedAt) {
            return null;
        }

        return max(
            0,
            $endedAt->getTimestamp() - $startedAt->getTimestamp()
        );
    }

    /**
     * Định dạng số giây thành HH:MM:SS.
     */
    private function formatDuration(?int $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }

        $seconds = max(0, $seconds);

        return sprintf(
            '%02d:%02d:%02d',
            intdiv($seconds, 3600),
            intdiv($seconds % 3600, 60),
            $seconds % 60
        );
    }

    /**
     * Định dạng thời điểm theo múi giờ ứng dụng.
     */
    private function formatDateTime($dateTime): ?string
    {
        if (!$dateTime) {
            return null;
        }

        return $dateTime->copy()
            ->timezone($this->displayTimezone())
            ->format('d/m/Y H:i:s');
    }

    /**
     * Phân loại độ khó dựa trên tỷ lệ trả lời đúng.
     *
     * Không gắn nhãn khi chưa đủ 30 lượt trả lời.
     */
    private function classifyDifficulty(?float $difficulty, int $answeredCount): string
    {
        if ($difficulty === null) {
            return 'Chưa có dữ liệu';
        }

        if ($answeredCount < self::MIN_ATTEMPTS_FOR_DIFFICULTY_LABEL) {
            return 'Chưa đủ mẫu đánh giá';
        }

        if ($difficulty < 0.3) {
            return 'Khó';
        }

        if ($difficulty < 0.7) {
            return 'Trung bình';
        }

        return 'Dễ';
    }

    /**
     * Nhận xét độ phân biệt câu hỏi.
     */
    private function classifyDiscrimination(?float $discrimination): string
    {
        if ($discrimination === null) {
            return 'Chưa đủ dữ liệu để tính D';
        }

        if ($discrimination < 0) {
            return 'Cần xem xét lại câu hỏi';
        }

        if ($discrimination < 0.2) {
            return 'Độ phân biệt thấp';
        }

        if ($discrimination < 0.4) {
            return 'Độ phân biệt trung bình';
        }

        return 'Độ phân biệt tốt';
    }

    /**
     * Tính toán dữ liệu thống kê dùng chung cho Vue và Excel.
     */
    private function buildStatisticsData(Exam $exam): array
    {
        // Mỗi lượt thi hoàn thành đều được tính,
        // kể cả trường hợp một sinh viên thi nhiều lần.
        $attempts = ExamAttempt::query()
            ->with([
                'student:id,name,email',
                'variant:id,exam_id,code',
                'variant.variantQuestions:id,exam_variant_id,question_id,position,score',
                'answers:id,exam_attempt_id,question_id,is_correct,score_awarded',
            ])
            ->where('exam_id', $exam->id)
            ->whereIn('status', ['submitted', 'expired'])
            ->whereNotNull('submitted_at')
            ->whereNotNull('score')
            ->orderByDesc('submitted_at')
            ->get();

        $totalScore = (float) $exam->total_score;
        $passScore = $totalScore * 0.5;

        // =====================================================
        // 1. THỐNG KÊ ĐIỂM
        // =====================================================

        $scores = $attempts
            ->pluck('score')
            ->map(fn ($score) => (float) $score);

        $attemptCount = $attempts->count();

        $averageScore = $scores->isNotEmpty()
            ? $scores->avg()
            : 0;

        $highestScore = $scores->isNotEmpty()
            ? $scores->max()
            : 0;

        $lowestScore = $scores->isNotEmpty()
            ? $scores->min()
            : 0;

        $passedCount = $scores->filter(
            fn ($score) => $score >= $passScore
        )->count();

        $failedCount = $attemptCount - $passedCount;

        $passRate = $attemptCount > 0
            ? ($passedCount / $attemptCount) * 100
            : 0;

        // Phân phối điểm theo thang 10.
        $distributionRanges = [
            ['label' => '0 - 2', 'min' => 0, 'max' => 2],
            ['label' => '2 - 4', 'min' => 2, 'max' => 4],
            ['label' => '4 - 6', 'min' => 4, 'max' => 6],
            ['label' => '6 - 8', 'min' => 6, 'max' => 8],
            ['label' => '8 - 10', 'min' => 8, 'max' => 10.000001],
        ];

        $scoreDistribution = collect($distributionRanges)
            ->map(function ($range) use ($scores, $totalScore) {
                $min = ($range['min'] / 10) * $totalScore;
                $max = ($range['max'] / 10) * $totalScore;

                return [
                    'label' => $range['label'],
                    'count' => $scores->filter(
                        fn ($score) => $score >= $min && $score < $max
                    )->count(),
                ];
            })
            ->values();

        // =====================================================
        // 2. TẬP HỢP CÂU HỎI
        // =====================================================

        $questionMap = collect();

        foreach ($exam->examQuestions as $examQuestion) {
            if ($examQuestion->question) {
                $questionMap->put(
                    $examQuestion->question_id,
                    $examQuestion->question
                );
            }
        }

        foreach ($exam->variants as $variant) {
            foreach ($variant->variantQuestions as $variantQuestion) {
                if ($variantQuestion->question) {
                    $questionMap->put(
                        $variantQuestion->question_id,
                        $variantQuestion->question
                    );
                }
            }
        }

        // =====================================================
        // 3. CÂU HỎI VÀ ĐIỂM TỐI ĐA TỪNG LƯỢT THI
        // =====================================================

        $attemptQuestionMap = [];
        $attemptMaxScores = [];

        foreach ($attempts as $attempt) {
            $questionScores = [];

            if ($attempt->variant_id && $attempt->variant) {
                foreach ($attempt->variant->variantQuestions as $vq) {
                    $questionScores[$vq->question_id] = (float) $vq->score;
                }
            } else {
                foreach ($exam->examQuestions as $eq) {
                    $questionScores[$eq->question_id] = (float) $eq->score;
                }
            }

            $attemptQuestionMap[$attempt->id] = $questionScores;
            $attemptMaxScores[$attempt->id] = array_sum($questionScores);
        }

        // =====================================================
        // 4. BẢN ĐỒ CÂU TRẢ LỜI
        // =====================================================

        $answerMap = [];

        foreach ($attempts as $attempt) {
            foreach ($attempt->answers as $answer) {
                $answerMap[$attempt->id][$answer->question_id] = $answer;
            }
        }

        // =====================================================
        // 5. XẾP HẠNG CHUNG CÁC LƯỢT THI
        // =====================================================

        // Chuẩn hóa điểm theo điểm tối đa thực tế của từng mã đề.
        $rankedAttempts = $attempts
            ->map(function ($attempt) use ($attemptMaxScores) {
                $maxScore = (float) (
                    $attemptMaxScores[$attempt->id] ?? 0
                );

                $normalizedScore = $maxScore > 0
                    ? ((float) $attempt->score / $maxScore) * 100
                    : 0;

                return [
                    'attempt_id' => $attempt->id,
                    'normalized_score' => $normalizedScore,
                ];
            })
            ->sort(function ($a, $b) {
                $comparison = $b['normalized_score']
                    <=> $a['normalized_score'];

                if ($comparison !== 0) {
                    return $comparison;
                }

                return $a['attempt_id'] <=> $b['attempt_id'];
            })
            ->values();

        $rankedAttemptCount = $rankedAttempts->count();

        // Nhóm 27% trên và 27% dưới.
        $overallGroupSize = (int) floor(
            $rankedAttemptCount * 0.27
        );

        $upperAttemptIds = collect();
        $lowerAttemptIds = collect();

        if ($overallGroupSize >= 1) {
            $upperAttemptIds = $rankedAttempts
                ->take($overallGroupSize)
                ->pluck('attempt_id');

            $lowerAttemptIds = $rankedAttempts
                ->slice(
                    $rankedAttemptCount - $overallGroupSize,
                    $overallGroupSize
                )
                ->pluck('attempt_id');
        }

        // =====================================================
        // 6. PHÂN TÍCH CHẤT LƯỢNG CÂU HỎI
        // =====================================================

        $itemStatistics = $questionMap->map(
            function ($question) use (
                $attempts,
                $attemptQuestionMap,
                $answerMap,
                $upperAttemptIds,
                $lowerAttemptIds,
                $overallGroupSize
            ) {
                $correctCount = 0;
                $answeredCount = 0;
                $assignedCount = 0;

                $totalAwarded = 0;
                $totalMaxScore = 0;

                $upperAssigned = 0;
                $upperCorrect = 0;

                $lowerAssigned = 0;
                $lowerCorrect = 0;

                foreach ($attempts as $attempt) {
                    $questionScores = $attemptQuestionMap[$attempt->id] ?? [];

                    if (!array_key_exists($question->id, $questionScores)) {
                        continue;
                    }

                    $assignedCount++;

                    $maxScore = (float) $questionScores[$question->id];

                    $answer = $answerMap[$attempt->id][$question->id] ?? null;

                    $isCorrect = $answer !== null
                        && (bool) $answer->is_correct;

                    $awardedScore = $answer !== null
                        ? (float) ($answer->score_awarded ?? 0)
                        : 0;

                    if ($answer !== null) {
                        $answeredCount++;
                    }

                    if ($isCorrect) {
                        $correctCount++;
                    }

                    $totalAwarded += $awardedScore;
                    $totalMaxScore += $maxScore;

                    if ($upperAttemptIds->contains($attempt->id)) {
                        $upperAssigned++;

                        if ($isCorrect) {
                            $upperCorrect++;
                        }
                    }

                    if ($lowerAttemptIds->contains($attempt->id)) {
                        $lowerAssigned++;

                        if ($isCorrect) {
                            $lowerCorrect++;
                        }
                    }
                }

                // Độ khó P = số lượt trả lời đúng / số lượt được giao.
                $difficulty = $assignedCount > 0
                    ? $correctCount / $assignedCount
                    : null;

                // Độ phân biệt D.
                $upperCorrectRate = null;
                $lowerCorrectRate = null;
                $discrimination = null;

                if (
                    $overallGroupSize >= 1
                    && $upperAssigned > 0
                    && $lowerAssigned > 0
                ) {
                    $upperCorrectRate = $upperCorrect / $upperAssigned;
                    $lowerCorrectRate = $lowerCorrect / $lowerAssigned;

                    $discrimination = $upperCorrectRate - $lowerCorrectRate;
                }

                // Chỉ phân loại độ khó khi đủ ít nhất 30 lượt trả lời.
                $difficultyLevel = $this->classifyDifficulty(
                    $difficulty,
                    $answeredCount
                );

                // Nhận xét độ phân biệt.
                $discriminationNote = $this->classifyDiscrimination(
                    $discrimination
                );

                return [
                    'question_id' => $question->id,
                    'content' => $question->content,
                    'type' => $question->type,

                    'chapter' => $question->chapter?->name,
                    'bloom_level' => $question->bloomLevel?->name,

                    'attempt_count' => $assignedCount,
                    'correct_count' => $correctCount,
                    'answered_count' => $answeredCount,

                    'difficulty' => $difficulty !== null
                        ? round($difficulty * 100, 2)
                        : null,

                    'difficulty_level' => $difficultyLevel,

                    // D có giá trị từ -1 đến 1.
                    'discrimination' => $discrimination !== null
                        ? round($discrimination, 3)
                        : null,

                    'upper_correct_rate' => $upperCorrectRate !== null
                        ? round($upperCorrectRate * 100, 2)
                        : null,

                    'lower_correct_rate' => $lowerCorrectRate !== null
                        ? round($lowerCorrectRate * 100, 2)
                        : null,

                    'average_score_awarded' => $assignedCount > 0
                        ? round($totalAwarded / $assignedCount, 3)
                        : 0,

                    'average_max_score' => $assignedCount > 0
                        ? round($totalMaxScore / $assignedCount, 3)
                        : 0,

                    'discrimination_note' => $discriminationNote,
                ];
            }
        )->values();

        // =====================================================
        // 7. KẾT QUẢ TỪNG LƯỢT THI
        // =====================================================

        $studentResults = $attempts->map(function ($attempt) {
            $durationSeconds = $this->calculateDurationSeconds($attempt);

            return [
                'attempt_id' => $attempt->id,

                'student_name' => $attempt->student?->name
                    ?? 'Không xác định',

                'student_email' => $attempt->student?->email ?? '',

                'variant_code' => $attempt->variant?->code ?? 'Đề chung',

                'score' => (float) $attempt->score,

                'status' => $attempt->status,

                'submitted_at' => $this->formatDateTime(
                    $attempt->submitted_at
                ),

                'expires_at' => $this->formatDateTime(
                    $attempt->expires_at
                ),

                'duration_seconds' => $durationSeconds,

                'duration_text' => $this->formatDuration(
                    $durationSeconds
                ),
            ];
        })->values();

        return [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'subject_name' => $exam->subject?->name,
                'subject_code' => $exam->subject?->code,
                'duration_minutes' => $exam->duration_minutes,
                'total_score' => $totalScore,
                'pass_score' => round($passScore, 2),
                'question_count' => $questionMap->count(),
            ],

            'summary' => [
                'total_attempts' => $attemptCount,
                'average_score' => round($averageScore, 2),
                'highest_score' => round($highestScore, 2),
                'lowest_score' => round($lowestScore, 2),
                'passed_count' => $passedCount,
                'failed_count' => $failedCount,
                'pass_rate' => round($passRate, 2),
            ],

            'score_distribution' => $scoreDistribution,
            'students' => $studentResults,
            'item_statistics' => $itemStatistics,
        ];
    }

    /**
     * Trang thống kê đề thi.
     */
    public function index($exam)
    {
        $exam = $this->findOwnedExam($exam);

        $data = $this->buildStatisticsData($exam);

        return Inertia::render(
            'Teacher/Exams/Statistics',
            $data
        );
    }

    /**
     * Xuất báo cáo Excel gồm 3 sheet.
     */
    public function export($exam)
    {
        $exam = $this->findOwnedExam($exam);

        $data = $this->buildStatisticsData($exam);

        $spreadsheet = new Spreadsheet();
        $tempFile = null;

        $spreadsheet->getProperties()
            ->setCreator('EduExam')
            ->setTitle('Báo cáo thống kê đề thi')
            ->setSubject('Thống kê kết quả và phân tích câu hỏi')
            ->setDescription('Báo cáo được xuất từ hệ thống EduExam.');

        $writeCell = function ($sheet, string $cell, $value): void {
            if (is_string($value)) {
                $sheet->setCellValueExplicit(
                    $cell,
                    $value,
                    DataType::TYPE_STRING
                );
            } else {
                $sheet->setCellValue($cell, $value);
            }
        };

        $styleHeader = function ($sheet, string $range): void {
            $sheet->getStyle($range)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '7895CB'],
                ],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => 'thin',
                        'color' => ['rgb' => 'D9E2F3'],
                    ],
                ],
            ]);
        };

        $styleBody = function ($sheet, string $range): void {
            $sheet->getStyle($range)->applyFromArray([
                'alignment' => [
                    'vertical' => 'center',
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => 'thin',
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ]);
        };

        try {
            // =================================================
            // SHEET 1: TỔNG QUAN
            // =================================================

            $overview = $spreadsheet->getActiveSheet();
            $overview->setTitle('Tổng quan');

            $overview->mergeCells('A1:B1');
            $overview->setCellValue(
                'A1',
                'BÁO CÁO THỐNG KÊ ĐỀ THI - EDUEXAM'
            );

            $overview->getStyle('A1:B1')->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 16,
                    'color' => ['rgb' => '365486'],
                ],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => 'DDEBFF'],
                ],
            ]);

            $overview->getRowDimension(1)->setRowHeight(32);

            $examInfo = [
                ['Thông tin', 'Giá trị'],
                ['Mã đề thi', $data['exam']['id']],
                ['Tên đề thi', $data['exam']['title'] ?? ''],
                ['Môn học', $data['exam']['subject_name'] ?? ''],
                ['Mã môn học', $data['exam']['subject_code'] ?? ''],
                ['Thời gian làm bài (phút)', $data['exam']['duration_minutes']],
                ['Tổng điểm đề thi', $data['exam']['total_score']],
                ['Điểm đạt (50% tổng điểm)', $data['exam']['pass_score']],
                ['Số câu hỏi trong đề và các mã đề', $data['exam']['question_count']],
                ['Tổng lượt thi hoàn thành', $data['summary']['total_attempts']],
                ['Điểm trung bình', $data['summary']['average_score']],
                ['Điểm cao nhất', $data['summary']['highest_score']],
                ['Điểm thấp nhất', $data['summary']['lowest_score']],
                ['Số lượt đạt', $data['summary']['passed_count']],
                ['Số lượt chưa đạt', $data['summary']['failed_count']],
                ['Tỷ lệ đạt (%)', $data['summary']['pass_rate']],
                [
                    'Thời điểm xuất báo cáo',
                    now()->timezone($this->displayTimezone())->format('d/m/Y H:i:s'),
                ],
            ];

            foreach ($examInfo as $rowIndex => $row) {
                $excelRow = $rowIndex + 3;

                $writeCell($overview, "A{$excelRow}", $row[0]);
                $writeCell($overview, "B{$excelRow}", $row[1]);
            }

            $styleHeader($overview, 'A3:B3');
            $styleBody($overview, 'A4:B19');

            $overview->getStyle('B13:B15')
                ->getNumberFormat()
                ->setFormatCode('0.00');

            $overview->getStyle('B18')
                ->getNumberFormat()
                ->setFormatCode('0.00');

            $overview->setCellValue('D3', 'Khoảng điểm');
            $overview->setCellValue('E3', 'Số lượt thi');

            $styleHeader($overview, 'D3:E3');

            foreach ($data['score_distribution'] as $index => $range) {
                $row = $index + 4;

                $writeCell($overview, "D{$row}", $range['label']);
                $writeCell($overview, "E{$row}", $range['count']);
            }

            if ($data['score_distribution']->isNotEmpty()) {
                $styleBody(
                    $overview,
                    'D4:E' . (3 + $data['score_distribution']->count())
                );
            }

            $overview->getColumnDimension('A')->setWidth(34);
            $overview->getColumnDimension('B')->setWidth(38);
            $overview->getColumnDimension('D')->setWidth(20);
            $overview->getColumnDimension('E')->setWidth(18);

            $overview->freezePane('A4');

            // =================================================
            // SHEET 2: KẾT QUẢ SINH VIÊN
            // =================================================

            $studentsSheet = $spreadsheet->createSheet();
            $studentsSheet->setTitle('Kết quả sinh viên');

            $studentHeaders = [
                'Mã lượt thi',
                'Họ tên sinh viên',
                'Email',
                'Mã đề',
                'Điểm',
                'Trạng thái',
                'Thời điểm nộp bài',
                'Thời gian làm bài',
            ];

            foreach ($studentHeaders as $index => $header) {
                $column = Coordinate::stringFromColumnIndex($index + 1);

                $writeCell($studentsSheet, "{$column}1", $header);
            }

            $styleHeader($studentsSheet, 'A1:H1');
            $studentsSheet->getRowDimension(1)->setRowHeight(30);

            foreach ($data['students'] as $index => $student) {
                $row = $index + 2;

                $statusLabel = match ($student['status']) {
                    'submitted' => 'Đã nộp bài',
                    'expired' => 'Hết giờ',
                    default => $student['status'],
                };

                $studentRow = [
                    $student['attempt_id'],
                    $student['student_name'],
                    $student['student_email'],
                    $student['variant_code'],
                    $student['score'],
                    $statusLabel,
                    $student['submitted_at'] ?? '',
                    $student['duration_text'] ?? '',
                ];

                foreach ($studentRow as $columnIndex => $value) {
                    $column = Coordinate::stringFromColumnIndex(
                        $columnIndex + 1
                    );

                    $writeCell(
                        $studentsSheet,
                        "{$column}{$row}",
                        $value
                    );
                }
            }

            $studentLastRow = max(
                1,
                $data['students']->count() + 1
            );

            if ($studentLastRow >= 2) {
                $styleBody(
                    $studentsSheet,
                    "A2:H{$studentLastRow}"
                );

                $studentsSheet->getStyle("E2:E{$studentLastRow}")
                    ->getNumberFormat()
                    ->setFormatCode('0.00');
            }

            $studentsSheet->getColumnDimension('A')->setWidth(14);
            $studentsSheet->getColumnDimension('B')->setWidth(26);
            $studentsSheet->getColumnDimension('C')->setWidth(32);
            $studentsSheet->getColumnDimension('D')->setWidth(16);
            $studentsSheet->getColumnDimension('E')->setWidth(12);
            $studentsSheet->getColumnDimension('F')->setWidth(18);
            $studentsSheet->getColumnDimension('G')->setWidth(22);
            $studentsSheet->getColumnDimension('H')->setWidth(20);

            $studentsSheet->freezePane('A2');

            if ($data['students']->isEmpty()) {
                $studentsSheet->mergeCells('A2:H2');

                $studentsSheet->setCellValue(
                    'A2',
                    'Chưa có lượt thi hoàn thành.'
                );
            } else {
                $studentsSheet->setAutoFilter(
                    "A1:H{$studentLastRow}"
                );
            }

            // =================================================
            // SHEET 3: PHÂN TÍCH CÂU HỎI
            // =================================================

            $itemsSheet = $spreadsheet->createSheet();
            $itemsSheet->setTitle('Phân tích câu hỏi');

            $itemHeaders = [
                'Mã câu hỏi',
                'Nội dung câu hỏi',
                'Loại câu hỏi',
                'Chương',
                'Mức độ Bloom',
                'Số lượt được giao',
                'Số lượt đã trả lời',
                'Số lượt trả lời đúng',
                'Độ khó P (%)',
                'Đánh giá độ khó',
                'Độ phân biệt D',
                'Tỷ lệ đúng nhóm trên (%)',
                'Tỷ lệ đúng nhóm dưới (%)',
                'Điểm trung bình đạt được',
                'Điểm tối đa trung bình',
                'Nhận xét độ phân biệt',
            ];

            foreach ($itemHeaders as $index => $header) {
                $column = Coordinate::stringFromColumnIndex($index + 1);

                $writeCell($itemsSheet, "{$column}1", $header);
            }

            $styleHeader($itemsSheet, 'A1:P1');
            $itemsSheet->getRowDimension(1)->setRowHeight(42);

            foreach ($data['item_statistics'] as $index => $item) {
                $row = $index + 2;

                $typeLabel = match ($item['type']) {
                    'single_choice' => 'Một đáp án đúng',
                    'multiple_choice' => 'Nhiều đáp án đúng',
                    default => $item['type'] ?? '',
                };

                $itemRow = [
                    $item['question_id'],
                    $item['content'] ?? '',
                    $typeLabel,
                    $item['chapter'] ?? '',
                    $item['bloom_level'] ?? '',
                    $item['attempt_count'],
                    $item['answered_count'],
                    $item['correct_count'],
                    $item['difficulty'],
                    $item['difficulty_level'],
                    $item['discrimination'],
                    $item['upper_correct_rate'],
                    $item['lower_correct_rate'],
                    $item['average_score_awarded'],
                    $item['average_max_score'],
                    $item['discrimination_note'],
                ];

                foreach ($itemRow as $columnIndex => $value) {
                    $column = Coordinate::stringFromColumnIndex(
                        $columnIndex + 1
                    );

                    $writeCell(
                        $itemsSheet,
                        "{$column}{$row}",
                        $value
                    );
                }
            }

            $itemLastRow = max(
                1,
                $data['item_statistics']->count() + 1
            );

            if ($itemLastRow >= 2) {
                $styleBody(
                    $itemsSheet,
                    "A2:P{$itemLastRow}"
                );

                $itemsSheet->getStyle("I2:I{$itemLastRow}")
                    ->getNumberFormat()
                    ->setFormatCode('0.00');

                $itemsSheet->getStyle("K2:K{$itemLastRow}")
                    ->getNumberFormat()
                    ->setFormatCode('0.000');

                $itemsSheet->getStyle("L2:M{$itemLastRow}")
                    ->getNumberFormat()
                    ->setFormatCode('0.00');

                $itemsSheet->getStyle("N2:O{$itemLastRow}")
                    ->getNumberFormat()
                    ->setFormatCode('0.000');
            }

            $itemsSheet->getColumnDimension('A')->setWidth(13);
            $itemsSheet->getColumnDimension('B')->setWidth(55);
            $itemsSheet->getColumnDimension('C')->setWidth(22);
            $itemsSheet->getColumnDimension('D')->setWidth(28);
            $itemsSheet->getColumnDimension('E')->setWidth(20);

            foreach (range('F', 'O') as $column) {
                $itemsSheet->getColumnDimension($column)->setWidth(19);
            }

            $itemsSheet->getColumnDimension('P')->setWidth(34);

            $itemsSheet->freezePane('A2');

            if ($data['item_statistics']->isEmpty()) {
                $itemsSheet->mergeCells('A2:P2');

                $itemsSheet->setCellValue(
                    'A2',
                    'Đề thi chưa có dữ liệu câu hỏi để phân tích.'
                );
            } else {
                $itemsSheet->setAutoFilter(
                    "A1:P{$itemLastRow}"
                );
            }

            // =================================================
            // HOÀN TẤT VÀ TẠO FILE EXCEL
            // =================================================

            $spreadsheet->setActiveSheetIndex(0);

            $fileName = 'EduExam_Thong_ke_de_thi_'
                . $exam->id
                . '_'
                . now()->timezone($this->displayTimezone())->format('Ymd_His')
                . '.xlsx';

            $tempFile = tempnam(
                sys_get_temp_dir(),
                'eduexam_'
            );

            if ($tempFile === false) {
                throw new RuntimeException(
                    'Không thể tạo file tạm để xuất báo cáo Excel.'
                );
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save($tempFile);

            clearstatcache(true, $tempFile);

            $fileSize = filesize($tempFile);

            if ($fileSize === false || $fileSize < 4) {
                throw new RuntimeException(
                    'File Excel được tạo không hợp lệ hoặc bị rỗng.'
                );
            }

            $fileHandle = fopen($tempFile, 'rb');

            if ($fileHandle === false) {
                throw new RuntimeException(
                    'Không thể đọc lại file Excel vừa tạo.'
                );
            }

            try {
                $signature = fread($fileHandle, 4);
            } finally {
                fclose($fileHandle);
            }

            if ($signature !== "PK\x03\x04") {
                throw new RuntimeException(
                    'File Excel được tạo không có chữ ký XLSX hợp lệ.'
                );
            }

            $spreadsheet->disconnectWorksheets();

            $this->clearOutputBuffers();

            return response()->download(
                $tempFile,
                $fileName,
                [
                    'Content-Type' =>
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Cache-Control' => 'max-age=0, must-revalidate',
                    'X-Content-Type-Options' => 'nosniff',
                ]
            )->deleteFileAfterSend(true);

        } catch (Throwable $exception) {
            $spreadsheet->disconnectWorksheets();

            if ($tempFile !== null && is_file($tempFile)) {
                @unlink($tempFile);
            }

            throw $exception;
        }
    }
}