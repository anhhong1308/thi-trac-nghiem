<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\BloomLevel;
use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextRun;
use Throwable;

class QuestionWordImportController extends Controller
{
    /**
     * Kiểm tra giảng viên đã được Admin duyệt môn học.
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
     * Kiểm tra câu hỏi đã tồn tại trong cùng môn học và chương.
     * Bao gồm câu hỏi tạo thủ công, Excel và Word.
     */
    private function questionAlreadyExists(
        int $subjectId,
        int $chapterId,
        string $content
    ): bool {
        $normalizedContent = $this->normalizeQuestionContent($content);

        $existingContents = DB::table('questions')
            ->where('subject_id', $subjectId)
            ->where('chapter_id', $chapterId)
            ->pluck('content');

        foreach ($existingContents as $existingContent) {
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
     * Kiểm tra định dạng đáp án đúng.
     */
    private function hasCorrectFormatting($style): bool
    {
        if (!$style) {
            return false;
        }

        $bold = method_exists($style, 'isBold')
            ? $style->isBold()
            : false;

        $italic = method_exists($style, 'isItalic')
            ? $style->isItalic()
            : false;

        $underline = method_exists($style, 'getUnderline')
            ? $style->getUnderline()
            : 'none';

        return (bool) $bold
            || (bool) $italic
            || (
                $underline !== null
                && $underline !== false
                && $underline !== ''
                && $underline !== 'none'
            );
    }

    /**
     * Đọc nội dung và định dạng của phần tử Word.
     */
    private function readElement($element): array
    {
        $text = '';
        $formatted = false;

        if ($element instanceof Text) {
            $text = $element->getText();

            $formatted = $this->hasCorrectFormatting(
                $element->getFontStyle()
            );
        } elseif ($element instanceof TextRun) {
            foreach ($element->getElements() as $child) {
                if ($child instanceof Text) {
                    $text .= $child->getText();

                    if ($this->hasCorrectFormatting(
                        $child->getFontStyle()
                    )) {
                        $formatted = true;
                    }
                } elseif (method_exists($child, 'getText')) {
                    $text .= $child->getText();
                }
            }
        } elseif (method_exists($element, 'getText')) {
            $text = $element->getText();
        }

        return [
            'text' => trim($text),
            'formatted' => $formatted,
        ];
    }

    /**
     * Thu thập nội dung Word, kể cả nội dung trong bảng.
     */
    private function collectTextBlocks(
        $element,
        array &$paragraphs
    ): void {
        if ($element instanceof Text || $element instanceof TextRun) {
            $item = $this->readElement($element);

            if ($item['text'] !== '') {
                $paragraphs[] = $item;
            }

            return;
        }

        if (method_exists($element, 'getRows')) {
            foreach ($element->getRows() as $row) {
                $this->collectTextBlocks($row, $paragraphs);
            }

            return;
        }

        if (method_exists($element, 'getCells')) {
            foreach ($element->getCells() as $cell) {
                $this->collectTextBlocks($cell, $paragraphs);
            }

            return;
        }

        if (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $child) {
                $this->collectTextBlocks($child, $paragraphs);
            }
        }
    }

    /**
     * Đọc toàn bộ tài liệu Word.
     */
    private function readDocument(string $path): array
    {
        $document = IOFactory::load($path);
        $paragraphs = [];

        foreach ($document->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $this->collectTextBlocks($element, $paragraphs);
            }
        }

        return $paragraphs;
    }

    /**
     * Phân tích câu hỏi từ Word.
     */
    private function parseQuestions(array $paragraphs): array
    {
        $subjectCode = null;
        $questions = [];
        $current = null;
        $readingExplanation = false;

        $saveQuestion = function () use (&$questions, &$current) {
            if ($current !== null) {
                $questions[] = $current;
                $current = null;
            }
        };

        foreach ($paragraphs as $paragraph) {
            $line = trim($paragraph['text']);

            if ($line === '') {
                continue;
            }

            // Mã môn học.
            if (preg_match(
                '/^(?:Mã\s*)?Môn\s*học\s*:\s*(.+)$/iu',
                $line,
                $matches
            )) {
                if ($current === null) {
                    $newSubjectCode = strtoupper(trim($matches[1]));

                    if (
                        $subjectCode !== null
                        && $subjectCode !== $newSubjectCode
                    ) {
                        $subjectCode = '';
                    } else {
                        $subjectCode = $newSubjectCode;
                    }

                    continue;
                }
            }

            // Nhận diện câu hỏi mới.
            if (preg_match(
                '/^Câu\s*\d+\s*[.:)\-]\s*(.*)$/iu',
                $line,
                $matches
            )) {
                $saveQuestion();

                $current = [
                    'content' => trim($matches[1]),
                    'chapter_name' => null,
                    'bloom_code' => null,
                    'options' => [],
                    'explanation' => null,
                    'parse_errors' => [],
                ];

                $readingExplanation = false;
                continue;
            }

            if ($current === null) {
                continue;
            }

            // Chương.
            if (preg_match(
                '/^Chương\s*:\s*(.+)$/iu',
                $line,
                $matches
            )) {
                $current['chapter_name'] = trim($matches[1]);
                $readingExplanation = false;
                continue;
            }

            // Bloom.
            if (preg_match(
                '/^(?:Bloom|Mức độ Bloom)\s*:\s*(.+)$/iu',
                $line,
                $matches
            )) {
                $current['bloom_code'] = strtoupper(trim($matches[1]));
                $readingExplanation = false;
                continue;
            }

            // Giải thích.
            if (preg_match(
                '/^(?:Giải thích|Giải thích đáp án)\s*:\s*(.*)$/iu',
                $line,
                $matches
            )) {
                $current['explanation'] = trim($matches[1]);
                $readingExplanation = true;
                continue;
            }

            // Phương án A, B, C, D.
            if (preg_match(
                '/^([A-D])\s*[.)\-:]\s*(.*)$/iu',
                $line,
                $matches
            )) {
                $letter = strtoupper($matches[1]);

                if (isset($current['options'][$letter])) {
                    $current['parse_errors'][] =
                        "Phương án {$letter} bị khai báo nhiều lần.";

                    $readingExplanation = false;
                    continue;
                }

                $current['options'][$letter] = [
                    'content' => trim($matches[2]),
                    'is_correct' => (bool) $paragraph['formatted'],
                ];

                $readingExplanation = false;
                continue;
            }

            // Nối các dòng giải thích.
            if ($readingExplanation) {
                $current['explanation'] = trim(
                    ($current['explanation'] ?? '') . "\n" . $line
                );

                continue;
            }

            // Nối các dòng nội dung câu hỏi.
            if (empty($current['options'])) {
                $current['content'] = trim(
                    $current['content'] . "\n" . $line
                );
            } else {
                $lastKey = array_key_last($current['options']);

                if ($lastKey !== null) {
                    $current['options'][$lastKey]['content'] .=
                        "\n" . $line;
                }
            }
        }

        $saveQuestion();

        return [
            'subject_code' => $subjectCode,
            'questions' => $questions,
        ];
    }

    /**
     * Lấy danh sách môn học giảng viên đã được duyệt.
     */
    private function getApprovedSubjects()
    {
        $subjectIds = DB::table('subject_teacher')
            ->where('user_id', Auth::id())
            ->where('status', 'approved')
            ->pluck('subject_id')
            ->unique()
            ->values();

        return Subject::whereIn('id', $subjectIds)
            ->where('is_active', true)
            ->with([
                'chapters' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('order')
                        ->orderBy('id');
                },
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    /**
     * Trang nhập câu hỏi.
     */
    public function index()
    {
        return Inertia::render('Teacher/Questions/Import', [
            'preview' => null,
            'subjects' => $this->getApprovedSubjects(),
            'bloomLevels' => BloomLevel::orderBy('level')
                ->get(['id', 'name', 'code', 'level']),
        ]);
    }

    /**
     * Tải Word lên và tạo bản xem trước.
     */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:docx',
                'max:5120',
            ],
        ], [
            'file.required' => 'Vui lòng chọn tệp Word.',
            'file.mimes' => 'Chỉ hỗ trợ tệp Word định dạng .docx.',
            'file.max' => 'Dung lượng tệp không được vượt quá 5MB.',
        ]);

        try {
            $documentData = $this->parseQuestions(
                $this->readDocument(
                    $request->file('file')->getRealPath()
                )
            );
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'file' => 'Không thể đọc tệp Word. Vui lòng kiểm tra lại tệp .docx.',
            ]);
        }

        $subjectCode = $documentData['subject_code'];
        $questions = $documentData['questions'];

        if (!$subjectCode) {
            return back()->withErrors([
                'file' => 'Không tìm thấy thông tin Môn học: hoặc Mã môn học: ở đầu file Word.',
            ]);
        }

        if (empty($questions)) {
            return back()->withErrors([
                'file' => 'Không tìm thấy câu hỏi. Hãy sử dụng cấu trúc Câu 1. Nội dung câu hỏi.',
            ]);
        }

        // Tìm môn học theo mã.
        $subject = Subject::whereRaw(
            'UPPER(code) = ?',
            [strtoupper(trim($subjectCode))]
        )
            ->where('is_active', true)
            ->first();

        if (!$subject) {
            return back()->withErrors([
                'file' => "Mã môn học {$subjectCode} không tồn tại hoặc môn học đang bị khóa.",
            ]);
        }

        // Kiểm tra quyền giảng viên.
        if (!$this->hasApprovedSubject((int) $subject->id)) {
            return back()->withErrors([
                'file' => 'Bạn chưa được Admin phê duyệt giảng dạy môn học này.',
            ]);
        }

        $previewRows = [];
        $validRows = [];
        $errorCount = 0;

        // Theo dõi câu hỏi đã xuất hiện trong file Word hiện tại.
        $importedQuestionKeys = [];

        foreach ($questions as $index => $question) {
            $errors = $question['parse_errors'] ?? [];

            $options = $question['options'] ?? [];
            $correctLetters = [];

            // Tìm chương.
            $chapterName = trim($question['chapter_name'] ?? '');
            $chapter = null;

            if ($chapterName === '') {
                $errors[] = 'Chưa khai báo Chương cho câu hỏi.';
            } else {
                $chapter = Chapter::where('subject_id', $subject->id)
                    ->where('is_active', true)
                    ->whereRaw(
                        'LOWER(TRIM(name)) = ?',
                        [mb_strtolower($chapterName)]
                    )
                    ->first();

                if (!$chapter) {
                    $errors[] =
                        "Không tìm thấy chương '{$chapterName}' trong môn học này.";
                }
            }

            // Tìm mức Bloom.
            $bloomCode = strtoupper(
                trim($question['bloom_code'] ?? '')
            );

            $bloom = null;

            if ($bloomCode === '') {
                $errors[] = 'Chưa khai báo Bloom cho câu hỏi.';
            } else {
                $bloom = BloomLevel::whereRaw(
                    'UPPER(code) = ?',
                    [$bloomCode]
                )->first();

                if (!$bloom) {
                    $errors[] = "Mã Bloom '{$bloomCode}' không hợp lệ.";
                }
            }

            // Kiểm tra nội dung.
            $content = trim($question['content'] ?? '');

            if ($content === '') {
                $errors[] = 'Nội dung câu hỏi không được để trống.';
            }

            // Kiểm tra số lượng phương án.
            if (count($options) < 2) {
                $errors[] = 'Câu hỏi phải có ít nhất 2 phương án.';
            }

            if (count($options) > 4) {
                $errors[] =
                    'Câu hỏi chỉ hỗ trợ tối đa 4 phương án A, B, C, D.';
            }

            // Kiểm tra nội dung phương án và đáp án đúng.
            foreach ($options as $letter => $option) {
                if (trim($option['content'] ?? '') === '') {
                    $errors[] =
                        "Phương án {$letter} không có nội dung.";
                }

                if (!empty($option['is_correct'])) {
                    $correctLetters[] = $letter;
                }
            }

            if (empty($correctLetters)) {
                $errors[] =
                    'Chưa tìm thấy đáp án đúng. Hãy in đậm, in nghiêng hoặc gạch chân đáp án đúng.';
            }

            // Chuẩn hóa phương án theo thứ tự A, B, C, D.
            $preparedOptions = [];

            foreach (['A', 'B', 'C', 'D'] as $letter) {
                if (!isset($options[$letter])) {
                    continue;
                }

                $preparedOptions[] = [
                    'content' => trim($options[$letter]['content']),
                    'is_correct' => (bool) $options[$letter]['is_correct'],
                ];
            }

            // Xác định loại câu hỏi.
            $type = count($correctLetters) === 1
                ? 'single_choice'
                : 'multiple_choice';

            // Kiểm tra trùng lặp.
            if ($chapter && $content !== '') {
                $normalizedContent = $this->normalizeQuestionContent($content);

                $questionKey = $subject->id
                    . '|'
                    . $chapter->id
                    . '|'
                    . $normalizedContent;

                // Trùng với câu hỏi đã tồn tại trong database.
                if (
                    $this->questionAlreadyExists(
                        (int) $subject->id,
                        (int) $chapter->id,
                        $content
                    )
                ) {
                    $errors[] =
                        'Câu hỏi này đã tồn tại trong ngân hàng câu hỏi của chương.';
                }

                // Trùng với câu hỏi khác trong cùng file Word.
                if (isset($importedQuestionKeys[$questionKey])) {
                    $errors[] =
                        'Câu hỏi bị trùng với một câu khác trong tệp Word.';
                } else {
                    $importedQuestionKeys[$questionKey] = true;
                }
            }

            $errors = array_values(array_unique($errors));
            $valid = empty($errors);

            // Chỉ đưa câu hỏi hợp lệ vào danh sách chờ nhập.
            if ($valid) {
                $validRows[] = [
                    'subject_id' => $subject->id,
                    'chapter_id' => $chapter->id,
                    'bloom_level_id' => $bloom->id,
                    'content' => $content,
                    'type' => $type,
                    'explanation' => $question['explanation'] ?? null,
                    'options' => $preparedOptions,
                ];
            } else {
                $errorCount++;
            }

            // Dữ liệu hiển thị bản xem trước.
            $previewRows[] = [
                'row_number' => $index + 1,
                'subject_code' => $subject->code,
                'chapter_name' => $chapterName,
                'bloom_code' => $bloomCode,
                'bloom_label' => $bloom?->name,
                'content' => $content,
                'type' => $type,
                'type_label' => $type === 'single_choice'
                    ? 'Một đáp án'
                    : 'Nhiều đáp án',
                'options' => $preparedOptions,
                'correct_answers' => implode(', ', $correctLetters),
                'valid' => $valid,
                'errors' => $errors,
            ];
        }

        // Lưu dữ liệu chờ xác nhận.
        // Tương thích với QuestionImportController::confirm().
        session()->put('question_import_preview', [
            'rows' => $validRows,
            'has_errors' => $errorCount > 0,
        ]);

        return Inertia::render('Teacher/Questions/Import', [
            'preview' => [
                'source' => 'word',
                'rows' => $previewRows,
                'total' => count($previewRows),
                'valid' => count($previewRows) - $errorCount,
                'invalid' => $errorCount,
            ],
            'subjects' => $this->getApprovedSubjects(),
            'bloomLevels' => BloomLevel::orderBy('level')
                ->get(['id', 'name', 'code', 'level']),
        ]);
    }

    /**
     * Tạo file Word mẫu.
     */
    public function downloadTemplate()
    {
        $tempPath = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'eduexam_word_'
            . bin2hex(random_bytes(8))
            . '.docx';

        try {
            $phpWord = new PhpWord();

            $phpWord->setDefaultFontName('Arial');
            $phpWord->setDefaultFontSize(12);

            $section = $phpWord->addSection([
                'marginTop' => 1000,
                'marginBottom' => 1000,
                'marginLeft' => 1200,
                'marginRight' => 1200,
            ]);

            $section->addTitle('MẪU NHẬP CÂU HỎI EDUExam', 1);

            $section->addText(
                'HƯỚNG DẪN SỬ DỤNG',
                ['bold' => true, 'size' => 14]
            );

            $instructions = [
                '1. Khai báo mã môn học một lần ở đầu tài liệu.',
                '2. Có thể dùng Môn học: hoặc Mã môn học:.',
                '3. Mỗi câu hỏi bắt đầu bằng Câu + số thứ tự.',
                '4. Mỗi câu phải khai báo Chương và Bloom.',
                '5. Tên chương phải khớp với tên chương trong EduExam.',
                '6. Bloom sử dụng mã REMEMBER, UNDERSTAND, APPLY, ANALYZE, EVALUATE hoặc CREATE.',
                '7. Mỗi câu có từ 2 đến 4 phương án A, B, C, D.',
                '8. Đáp án đúng phải được in đậm, in nghiêng hoặc gạch chân.',
                '9. Giải thích là thông tin không bắt buộc.',
            ];

            foreach ($instructions as $instruction) {
                $section->addText($instruction);
            }

            $section->addTextBreak(1);

            $section->addText(
                'THÔNG TIN CHUNG',
                ['bold' => true, 'size' => 14]
            );

            $section->addText(
                'Môn học: CSDL01',
                ['bold' => true]
            );

            $section->addText(
                'Lưu ý: Thay CSDL01 bằng mã môn học mà giảng viên đã được Admin phê duyệt.'
            );

            $section->addTextBreak(1);

            // Câu 1.
            $section->addText(
                'Câu 1. Cơ sở dữ liệu là gì?',
                ['bold' => true]
            );

            $section->addText(
                'Chương: Tổng quan về cơ sở dữ liệu'
            );

            $section->addText('Bloom: REMEMBER');

            $section->addText('A. Một ngôn ngữ lập trình.');

            $section->addText(
                'B. Một tập hợp dữ liệu có tổ chức.',
                ['bold' => true]
            );

            $section->addText('C. Một hệ điều hành.');

            $section->addText('D. Một thiết bị phần cứng.');

            $section->addText(
                'Giải thích: Cơ sở dữ liệu là tập hợp dữ liệu có tổ chức, được lưu trữ và quản lý.'
            );

            $section->addTextBreak(1);

            // Câu 2.
            $section->addText(
                'Câu 2. Những thành phần nào sau đây là hệ quản trị cơ sở dữ liệu?',
                ['bold' => true]
            );

            $section->addText(
                'Chương: Mô hình thực thể liên kết (ER)'
            );

            $section->addText('Bloom: UNDERSTAND');

            $section->addText(
                'A. MySQL.',
                ['bold' => true]
            );

            $section->addText(
                'B. Microsoft SQL Server.',
                ['bold' => true]
            );

            $section->addText('C. Microsoft Word.');

            $section->addText('D. PowerPoint.');

            $section->addText(
                'Giải thích: MySQL và Microsoft SQL Server là các hệ quản trị cơ sở dữ liệu.'
            );

            // Tạo DOCX.
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tempPath);

            if (!is_file($tempPath) || filesize($tempPath) === 0) {
                throw new \RuntimeException(
                    'Không thể tạo file Word mẫu.'
                );
            }

            // Kiểm tra cấu trúc DOCX.
            $zip = new \ZipArchive();
            $zipResult = $zip->open($tempPath);

            if ($zipResult !== true) {
                throw new \RuntimeException(
                    'File DOCX không có cấu trúc ZIP hợp lệ.'
                );
            }

            $hasContentTypes = $zip->locateName(
                '[Content_Types].xml'
            ) !== false;

            $hasDocument = $zip->locateName(
                'word/document.xml'
            ) !== false;

            $zip->close();

            if (!$hasContentTypes || !$hasDocument) {
                throw new \RuntimeException(
                    'File DOCX thiếu thành phần cần thiết.'
                );
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            return response()->download(
                $tempPath,
                'mau_import_cau_hoi.docx',
                [
                    'Content-Type' =>
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'Cache-Control' =>
                        'no-store, no-cache, must-revalidate',
                ]
            )->deleteFileAfterSend(true);

        } catch (Throwable $e) {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }

            report($e);

            return back()->withErrors([
                'file' => 'Không thể tạo file Word mẫu. Vui lòng thử lại.',
            ]);
        }
    }
}
