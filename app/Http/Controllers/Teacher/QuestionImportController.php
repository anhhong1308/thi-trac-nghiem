<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\BloomLevel;
use App\Models\Chapter;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Throwable;

class QuestionImportController extends Controller
{
    /**
     * Chuẩn hóa mã môn học.
     */
    private function normalizeSubjectCode(string $code): string
    {
        $code = strtoupper(trim($code));

        $aliases = [
            'LSD' => 'LSDCSVN01',
            'CSDL' => 'CSDL01',
        ];

        return $aliases[$code] ?? $code;
    }

    /**
     * Chuẩn hóa mã Bloom.
     */
    private function normalizeBloomCode(string $code): string
    {
        $code = mb_strtoupper(trim($code), 'UTF-8');

        $aliases = [
            'NHỚ' => 'REMEMBER',
            'REMEMBER' => 'REMEMBER',
            'NB' => 'REMEMBER',

            'HIỂU' => 'UNDERSTAND',
            'UNDERSTAND' => 'UNDERSTAND',
            'TH' => 'UNDERSTAND',

            'VẬN DỤNG' => 'APPLY',
            'APPLY' => 'APPLY',
            'VD' => 'APPLY',

            'PHÂN TÍCH' => 'ANALYZE',
            'ANALYZE' => 'ANALYZE',
            'PT' => 'ANALYZE',

            'ĐÁNH GIÁ' => 'EVALUATE',
            'EVALUATE' => 'EVALUATE',
            'DG' => 'EVALUATE',

            'SÁNG TẠO' => 'CREATE',
            'CREATE' => 'CREATE',
            'ST' => 'CREATE',
        ];

        return $aliases[$code] ?? $code;
    }

    /**
     * Chuẩn hóa loại câu hỏi.
     */
    private function normalizeQuestionType(string $type): ?string
    {
        $type = mb_strtolower(trim($type), 'UTF-8');

        $aliases = [
            'một đáp án' => 'single_choice',
            'mot dap an' => 'single_choice',
            'một đáp án đúng' => 'single_choice',
            '1 đáp án' => 'single_choice',
            'tn' => 'single_choice',
            'single_choice' => 'single_choice',

            'nhiều đáp án' => 'multiple_choice',
            'nhieu dap an' => 'multiple_choice',
            'nhiều đáp án đúng' => 'multiple_choice',
            'nn' => 'multiple_choice',
            'multiple_choice' => 'multiple_choice',
        ];

        return $aliases[$type] ?? null;
    }

    /**
     * Chuẩn hóa nội dung để so sánh câu hỏi trùng.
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
     * Lấy các môn học đã được Admin duyệt.
     */
    private function approvedSubjectIds(): array
    {
        return DB::table('subject_teacher')
            ->where('user_id', Auth::id())
            ->where('status', 'approved')
            ->pluck('subject_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Kiểm tra quyền sử dụng môn học.
     */
    private function hasApprovedSubject(int $subjectId): bool
    {
        return DB::table('subject_teacher')
            ->where('user_id', Auth::id())
            ->where('subject_id', $subjectId)
            ->where('status', 'approved')
            ->exists();
    }

    /**
     * Kiểm tra nội dung câu hỏi đã tồn tại trong ngân hàng hay chưa.
     *
     * Phạm vi kiểm tra: cùng môn học và cùng chương.
     */
    private function questionAlreadyExists(
        int $subjectId,
        int $chapterId,
        string $content
    ): bool {
        $normalizedContent = $this->normalizeQuestionContent($content);

        if ($normalizedContent === '') {
            return false;
        }

        $existingQuestions = Question::query()
            ->where('subject_id', $subjectId)
            ->where('chapter_id', $chapterId)
            ->pluck('content');

        foreach ($existingQuestions as $existingContent) {
            if (
                $this->normalizeQuestionContent($existingContent)
                === $normalizedContent
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Trang nhập câu hỏi.
     */
    public function index()
    {
        return Inertia::render('Teacher/Questions/Import', [
            'preview' => null,
        ]);
    }

    /**
     * Tạo tệp Excel mẫu.
     */
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $tempFile = null;
        $contents = null;

        try {
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('CauHoi');

            $headers = [
                'subject_code',
                'chapter_name',
                'bloom_code',
                'question_type',
                'question_content',
                'option_a',
                'option_b',
                'option_c',
                'option_d',
                'correct_answers',
                'explanation',
            ];

            $sheet->fromArray($headers, null, 'A1');

            $sheet->getStyle('A1:K1')->getFont()
                ->setBold(true)
                ->getColor()
                ->setRGB('FFFFFF');

            $sheet->getStyle('A1:K1')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()
                ->setRGB('4776B8');

            $sheet->getStyle('A1:K1')->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);

            $widths = [
                'A' => 18,
                'B' => 30,
                'C' => 22,
                'D' => 22,
                'E' => 55,
                'F' => 30,
                'G' => 30,
                'H' => 30,
                'I' => 30,
                'J' => 20,
                'K' => 45,
            ];

            foreach ($widths as $column => $width) {
                $sheet->getColumnDimension($column)->setWidth($width);
            }

            $sheet->getRowDimension(1)->setRowHeight(32);
            $sheet->freezePane('A2');
            $sheet->setAutoFilter('A1:K1');
            $sheet->setShowGridlines(true);

            $guide = $spreadsheet->createSheet();
            $guide->setTitle('HuongDan');

            $instructions = [
                ['HƯỚNG DẪN NHẬP CÂU HỎI TỪ EXCEL - EDUEXAM'],
                ['Mỗi dòng trong trang tính CauHoi tương ứng với một câu hỏi.'],
                ['Không đổi tên trang tính CauHoi và không thay đổi tên hoặc thứ tự các cột.'],
                [''],
                ['1. GIẢI THÍCH CÁC CỘT'],
                ['subject_code: Mã môn học đã được Admin phê duyệt cho giảng viên.'],
                ['chapter_name: Tên chương phải trùng với tên chương trong hệ thống.'],
                ['bloom_code: Nhập Nhớ, Hiểu, Vận dụng, Phân tích, Đánh giá hoặc Sáng tạo.'],
                ['question_type: Nhập Một đáp án hoặc Nhiều đáp án.'],
                ['question_content: Nội dung câu hỏi.'],
                ['option_a đến option_d: Nội dung các phương án trả lời. Cần ít nhất 2 phương án.'],
                ['correct_answers: Ghi chữ cái đáp án đúng. Ví dụ: A hoặc A,C hoặc B,D.'],
                ['explanation: Giải thích đáp án. Có thể để trống.'],
                [''],
                ['2. CÁC MỨC ĐỘ NHẬN THỨC'],
                ['Nhớ: Nhận biết và ghi nhớ kiến thức.'],
                ['Hiểu: Giải thích và diễn đạt lại kiến thức.'],
                ['Vận dụng: Áp dụng kiến thức để giải quyết vấn đề.'],
                ['Phân tích: Phân tích, so sánh và tìm mối quan hệ.'],
                ['Đánh giá: Nhận xét và đưa ra kết luận có căn cứ.'],
                ['Sáng tạo: Tạo ra ý tưởng hoặc giải pháp mới.'],
                [''],
                ['3. CÁC LOẠI CÂU HỎI'],
                ['Một đáp án: Câu hỏi chỉ có chính xác một đáp án đúng.'],
                ['Nhiều đáp án: Câu hỏi có ít nhất một đáp án đúng.'],
                [''],
                ['4. MÃ MÔN HỌC'],
                ['LSDCSVN01: Lịch sử Đảng Cộng sản Việt Nam.'],
                ['CSDL01: Cơ sở dữ liệu.'],
                [''],
                ['5. QUY ĐỊNH KHI NHẬP CÂU HỎI'],
                ['Mỗi câu hỏi phải có nội dung và ít nhất hai phương án.'],
                ['Đáp án đúng phải tương ứng với phương án đã nhập.'],
                ['Câu hỏi Một đáp án phải có chính xác một đáp án đúng.'],
                ['Câu hỏi Nhiều đáp án phải có ít nhất một đáp án đúng.'],
                ['Tên chương phải thuộc đúng môn học đã chọn.'],
                ['Không nhập câu hỏi trùng nội dung trong cùng chương.'],
                ['Có thể để trống phần giải thích đáp án.'],
                ['Sau khi hoàn tất, tải tệp lên EduExam để kiểm tra trước khi lưu.'],
            ];

            $guide->fromArray($instructions, null, 'A1');
            $guide->getColumnDimension('A')->setWidth(115);

            $lastRow = count($instructions);

            $guide->getStyle("A1:A{$lastRow}")->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);

            $guide->getStyle('A1')->getFont()
                ->setBold(true)
                ->setSize(15)
                ->getColor()
                ->setRGB('4776B8');

            foreach ([5, 15, 23, 27, 30] as $row) {
                $guide->getStyle("A{$row}")->getFont()
                    ->setBold(true)
                    ->getColor()
                    ->setRGB('4776B8');
            }

            foreach (range(1, $lastRow) as $row) {
                $guide->getRowDimension($row)->setRowHeight(
                    $row === 1 ? 36 : 25
                );
            }

            $guide->setShowGridlines(true);
            $spreadsheet->setActiveSheetIndex(0);

            $tempFile = tempnam(sys_get_temp_dir(), 'eduexam_');

            if ($tempFile === false) {
                throw new \RuntimeException(
                    'Không thể tạo tệp Excel mẫu.'
                );
            }

            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save($tempFile);

            $contents = file_get_contents($tempFile);

            if (
                $contents === false ||
                strlen($contents) < 4 ||
                substr($contents, 0, 2) !== 'PK'
            ) {
                throw new \RuntimeException(
                    'Tệp Excel được tạo không có định dạng hợp lệ.'
                );
            }
        } catch (Throwable $e) {
            if ($tempFile && is_file($tempFile)) {
                @unlink($tempFile);
            }

            throw $e;
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        if ($tempFile && is_file($tempFile)) {
            @unlink($tempFile);
        }

        while (ob_get_level() > 0) {
            if (!@ob_end_clean()) {
                @ob_clean();
                break;
            }
        }

        return response($contents, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="mau_import_cau_hoi.xlsx"',
            'Content-Length' => (string) strlen($contents),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Xem trước và kiểm tra dữ liệu Excel.
     */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:5120',
            ],
        ], [
            'file.required' => 'Vui lòng chọn tệp Excel cần nhập.',
            'file.mimes' => 'Chỉ hỗ trợ tệp Excel định dạng .xlsx hoặc .xls.',
            'file.max' => 'Dung lượng tệp không được vượt quá 5MB.',
        ]);

        try {
            $spreadsheet = IOFactory::load(
                $request->file('file')->getRealPath()
            );

            $sheet = $spreadsheet->getSheetByName('CauHoi');

            if (!$sheet) {
                $spreadsheet->disconnectWorksheets();

                return back()->withErrors([
                    'file' => 'Không tìm thấy trang tính CauHoi. Vui lòng sử dụng đúng tệp Excel mẫu của EduExam.',
                ]);
            }

            $excelRows = $sheet->toArray(null, true, false, false);

            $spreadsheet->disconnectWorksheets();
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'file' => 'Không thể đọc tệp Excel. Vui lòng kiểm tra lại tệp hoặc tải tệp mẫu mới.',
            ]);
        }

        $headers = [
            'subject_code',
            'chapter_name',
            'bloom_code',
            'question_type',
            'question_content',
            'option_a',
            'option_b',
            'option_c',
            'option_d',
            'correct_answers',
            'explanation',
        ];

        $actualHeaders = array_map(
            fn ($value) => strtolower(trim((string) $value)),
            array_slice($excelRows[0] ?? [], 0, count($headers))
        );

        if ($actualHeaders !== $headers) {
            return back()->withErrors([
                'file' => 'Tên hoặc thứ tự các cột trong tệp Excel không đúng mẫu. Vui lòng tải lại tệp mẫu.',
            ]);
        }

        $approvedSubjectIds = $this->approvedSubjectIds();

        if (empty($approvedSubjectIds)) {
            return back()->withErrors([
                'file' => 'Bạn chưa được Admin phê duyệt môn học nào. Vui lòng đăng ký môn học và chờ phê duyệt.',
            ]);
        }

        $previewRows = [];
        $validRows = [];
        $errorCount = 0;

        // Phát hiện câu hỏi trùng ngay trong tệp đang nhập.
        $importedQuestionKeys = [];

        foreach (array_slice($excelRows, 1) as $index => $row) {
            $row = array_pad($row, count($headers), null);
            $data = [];

            foreach ($headers as $columnIndex => $header) {
                $data[$header] = trim(
                    (string) ($row[$columnIndex] ?? '')
                );
            }

            if (count(array_filter(
                $data,
                fn ($value) => $value !== ''
            )) === 0) {
                continue;
            }

            $rowNumber = $index + 2;
            $errors = [];

            $subjectCode = $this->normalizeSubjectCode(
                $data['subject_code']
            );

            $subject = Subject::where('code', $subjectCode)
                ->whereIn('id', $approvedSubjectIds)
                ->first();

            if (!$subject) {
                $existingSubject = Subject::where(
                    'code',
                    $subjectCode
                )->exists();

                $errors[] = $existingSubject
                    ? "Bạn chưa được Admin phê duyệt môn học có mã '{$subjectCode}'."
                    : "Mã môn học '{$data['subject_code']}' không tồn tại.";
            } elseif (!$subject->is_active) {
                $errors[] = "Môn học '{$subject->name}' hiện không hoạt động.";
            }

            $chapter = null;

            if ($subject) {
                $chapter = Chapter::where('subject_id', $subject->id)
                    ->where('name', $data['chapter_name'])
                    ->first();

                if (!$chapter) {
                    $errors[] = "Chương '{$data['chapter_name']}' không tồn tại trong môn học '{$subject->name}'.";
                } elseif (
                    isset($chapter->is_active) &&
                    !$chapter->is_active
                ) {
                    $errors[] = "Chương '{$chapter->name}' hiện không hoạt động.";
                }
            }

            $bloomCode = $this->normalizeBloomCode(
                $data['bloom_code']
            );

            $bloomLevel = BloomLevel::where('code', $bloomCode)
                ->first();

            if (!$bloomLevel) {
                $errors[] = "Mức độ nhận thức '{$data['bloom_code']}' không hợp lệ.";
            }

            $type = $this->normalizeQuestionType(
                $data['question_type']
            );

            if ($type === null) {
                $errors[] = "Loại câu hỏi '{$data['question_type']}' không hợp lệ. Hãy nhập Một đáp án hoặc Nhiều đáp án.";
            }

            if ($data['question_content'] === '') {
                $errors[] = 'Nội dung câu hỏi không được để trống.';
            }

            $options = [];

            foreach (['A', 'B', 'C', 'D'] as $letter) {
                $content = trim(
                    $data['option_' . strtolower($letter)]
                );

                if ($content !== '') {
                    $options[$letter] = $content;
                }
            }

            if (count($options) < 2) {
                $errors[] = 'Câu hỏi phải có ít nhất 2 phương án trả lời.';
            }

            // Kiểm tra nội dung phương án bị trùng.
            $normalizedOptions = [];

            foreach ($options as $letter => $optionContent) {
                $normalizedOption = $this->normalizeQuestionContent(
                    $optionContent
                );

                if (in_array($normalizedOption, $normalizedOptions, true)) {
                    $errors[] = "Phương án {$letter} bị trùng nội dung với một phương án khác.";
                }

                $normalizedOptions[] = $normalizedOption;
            }

            $answerText = mb_strtoupper(
                trim($data['correct_answers']),
                'UTF-8'
            );

            $answerText = preg_replace(
                '/\s+VÀ\s+/u',
                ',',
                $answerText
            );

            $correctAnswers = array_values(array_unique(array_filter(
                preg_split('/[\s,;|\/]+/', $answerText)
            )));

            if (count($correctAnswers) === 0) {
                $errors[] = 'Vui lòng nhập ít nhất một đáp án đúng.';
            }

            foreach ($correctAnswers as $answer) {
                if (!in_array($answer, ['A', 'B', 'C', 'D'], true)) {
                    $errors[] = "Ký hiệu đáp án '{$answer}' không hợp lệ. Chỉ sử dụng A, B, C hoặc D.";
                    continue;
                }

                if (!isset($options[$answer])) {
                    $errors[] = "Đáp án {$answer} được đánh dấu đúng nhưng chưa có nội dung phương án.";
                }
            }

            if (
                $type === 'single_choice' &&
                count($correctAnswers) !== 1
            ) {
                $errors[] = 'Câu hỏi Một đáp án phải có chính xác một đáp án đúng.';
            }

            // Câu hỏi nhiều đáp án chỉ cần ít nhất một đáp án đúng.
            if (
                $type === 'multiple_choice' &&
                count($correctAnswers) < 1
            ) {
                $errors[] = 'Câu hỏi Nhiều đáp án phải có ít nhất một đáp án đúng.';
            }

            // Kiểm tra câu hỏi trùng trong ngân hàng.
            if (
                $subject &&
                $chapter &&
                $data['question_content'] !== ''
            ) {
                if ($this->questionAlreadyExists(
                    (int) $subject->id,
                    (int) $chapter->id,
                    $data['question_content']
                )) {
                    $errors[] = 'Câu hỏi này đã tồn tại trong ngân hàng câu hỏi của chương.';
                }

                // Kiểm tra trùng giữa các dòng trong cùng tệp.
                $questionKey = $subject->id . ':' .
                    $chapter->id . ':' .
                    $this->normalizeQuestionContent(
                        $data['question_content']
                    );

                if (isset($importedQuestionKeys[$questionKey])) {
                    $errors[] = 'Câu hỏi bị trùng với một câu khác trong tệp nhập.';
                } else {
                    $importedQuestionKeys[$questionKey] = true;
                }
            }

            $preparedOptions = [];

            foreach ($options as $letter => $content) {
                $preparedOptions[] = [
                    'content' => $content,
                    'is_correct' => in_array(
                        $letter,
                        $correctAnswers,
                        true
                    ),
                ];
            }

            $valid = count($errors) === 0;

            if ($valid) {
                $validRows[] = [
                    'subject_id' => $subject->id,
                    'chapter_id' => $chapter->id,
                    'bloom_level_id' => $bloomLevel->id,
                    'content' => $data['question_content'],
                    'type' => $type,
                    'explanation' => $data['explanation'] ?: null,
                    'options' => $preparedOptions,
                ];
            } else {
                $errorCount++;
            }

            $previewRows[] = [
                'row_number' => $rowNumber,
                'subject_code' => $subjectCode,
                'chapter_name' => $data['chapter_name'],
                'bloom_code' => $bloomCode,
                'bloom_label' => $bloomLevel?->name ?? $data['bloom_code'],
                'content' => $data['question_content'],
                'type' => $type,
                'type_label' => match ($type) {
                    'single_choice' => 'Một đáp án',
                    'multiple_choice' => 'Nhiều đáp án',
                    default => 'Chưa xác định',
                },
                'options' => $preparedOptions,
                'correct_answers' => implode(', ', $correctAnswers),
                'valid' => $valid,
                'errors' => $errors,
            ];
        }

        if (count($previewRows) === 0) {
            return back()->withErrors([
                'file' => 'Tệp Excel chưa có dữ liệu câu hỏi.',
            ]);
        }

        // Lưu dữ liệu xem trước và số câu không hợp lệ vào session.
        session()->put('question_import_preview', [
            'rows' => $validRows,
            'has_errors' => $errorCount > 0,
            'invalid_count' => $errorCount,
            'total_count' => count($previewRows),
            'source' => 'excel',
        ]);

        return Inertia::render('Teacher/Questions/Import', [
            'preview' => [
                'source' => 'excel',
                'rows' => $previewRows,
                'total' => count($previewRows),
                'valid' => count($previewRows) - $errorCount,
                'invalid' => $errorCount,
            ],
        ]);
    }

    /**
     * Xác nhận và lưu câu hỏi từ Excel hoặc Word.
     */
    public function confirm(Request $request)
    {
        $preview = session()->get('question_import_preview');

        if (!$preview || !isset($preview['rows'])) {
            return redirect()
                ->route('teacher.questions.import')
                ->withErrors([
                    'file' => 'Không tìm thấy dữ liệu xem trước. Vui lòng tải tệp lên và kiểm tra lại.',
                ]);
        }

        $rows = $preview['rows'];

        if (empty($rows)) {
            session()->forget('question_import_preview');

            return redirect()
                ->route('teacher.questions.import')
                ->withErrors([
                    'file' => 'Không có câu hỏi hợp lệ để nhập vào hệ thống.',
                ]);
        }

        $userId = $request->user()->id;

        /*
         * Kiểm tra lại quyền và dữ liệu trước khi lưu.
         */
        foreach ($rows as $row) {
            if (
                empty($row['subject_id']) ||
                empty($row['chapter_id']) ||
                empty($row['bloom_level_id']) ||
                empty($row['content']) ||
                empty($row['options'])
            ) {
                session()->forget('question_import_preview');

                return redirect()
                    ->route('teacher.questions.import')
                    ->withErrors([
                        'file' => 'Dữ liệu xem trước không đầy đủ hoặc không hợp lệ. Vui lòng nhập lại tệp.',
                    ]);
            }

            if (!$this->hasApprovedSubject((int) $row['subject_id'])) {
                session()->forget('question_import_preview');

                return redirect()
                    ->route('teacher.questions.import')
                    ->withErrors([
                        'file' => 'Quyền sử dụng một hoặc nhiều môn học đã thay đổi. Vui lòng kiểm tra đăng ký môn học.',
                    ]);
            }

            $subjectActive = Subject::where('id', $row['subject_id'])
                ->where('is_active', true)
                ->exists();

            if (!$subjectActive) {
                session()->forget('question_import_preview');

                return redirect()
                    ->route('teacher.questions.import')
                    ->withErrors([
                        'file' => 'Một hoặc nhiều môn học đã bị vô hiệu hóa.',
                    ]);
            }

            $chapterQuery = Chapter::where('id', $row['chapter_id'])
                ->where('subject_id', $row['subject_id']);

            if (Schema::hasColumn('chapters', 'is_active')) {
                $chapterQuery->where('is_active', true);
            }

            if (!$chapterQuery->exists()) {
                session()->forget('question_import_preview');

                return redirect()
                    ->route('teacher.questions.import')
                    ->withErrors([
                        'file' => 'Một hoặc nhiều chương không còn hợp lệ hoặc đã bị vô hiệu hóa.',
                    ]);
            }

            if (!BloomLevel::where(
                'id',
                $row['bloom_level_id']
            )->exists()) {
                session()->forget('question_import_preview');

                return redirect()
                    ->route('teacher.questions.import')
                    ->withErrors([
                        'file' => 'Một hoặc nhiều mức độ nhận thức không còn hợp lệ.',
                    ]);
            }

            if (
                !in_array(
                    $row['type'] ?? null,
                    ['single_choice', 'multiple_choice'],
                    true
                )
            ) {
                session()->forget('question_import_preview');

                return redirect()
                    ->route('teacher.questions.import')
                    ->withErrors([
                        'file' => 'Có câu hỏi có loại câu hỏi không hợp lệ.',
                    ]);
            }
        }

        $importedCount = 0;
        $duplicateCount = 0;

        try {
            DB::transaction(function () use (
                $rows,
                $userId,
                &$importedCount,
                &$duplicateCount
            ) {
                // Kiểm tra trùng lần cuối trước khi tạo câu hỏi.
                foreach ($rows as $row) {
                    $duplicate = $this->questionAlreadyExists(
                        (int) $row['subject_id'],
                        (int) $row['chapter_id'],
                        $row['content']
                    );

                    if ($duplicate) {
                        $duplicateCount++;
                        continue;
                    }

                    $question = Question::create([
                        'subject_id' => $row['subject_id'],
                        'chapter_id' => $row['chapter_id'],
                        'bloom_level_id' => $row['bloom_level_id'],
                        'created_by' => $userId,
                        'content' => trim($row['content']),
                        'type' => $row['type'],
                        'explanation' => $row['explanation'] ?? null,
                        'status' => 'active',
                    ]);

                    foreach (array_values($row['options']) as $index => $option) {
                        $question->options()->create([
                            'content' => trim($option['content']),
                            'is_correct' => (bool) $option['is_correct'],
                            'position' => $index + 1,
                        ]);
                    }

                    $importedCount++;
                }
            });
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('teacher.questions.import')
                ->withErrors([
                    'file' => 'Đã xảy ra lỗi khi lưu câu hỏi. Giao dịch đã được hoàn tác, vui lòng thử lại.',
                ]);
        }

        $invalidCount = (int) ($preview['invalid_count'] ?? 0);

        // Xóa dữ liệu xem trước sau khi xử lý hoàn tất.
        session()->forget('question_import_preview');

        if ($importedCount === 0) {
            return redirect()
                ->route('teacher.questions.import')
                ->withErrors([
                    'file' => 'Không có câu hỏi mới được nhập. Các câu hợp lệ có thể đã tồn tại trong ngân hàng câu hỏi.',
                ]);
        }

        $message = "Nhập thành công {$importedCount} câu hỏi.";

        if ($duplicateCount > 0) {
            $message .= " Đã bỏ qua {$duplicateCount} câu bị trùng trong ngân hàng.";
        }

        if ($invalidCount > 0) {
            $message .= " Có {$invalidCount} câu không hợp lệ đã được bỏ qua ở bước xem trước.";
        } elseif (!empty($preview['has_errors'])) {
            $message .= ' Các câu không hợp lệ đã được bỏ qua ở bước xem trước.';
        }

        return redirect()
            ->route('teacher.questions.index')
            ->with('success', $message);
    }
}
