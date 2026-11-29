<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ChapterController extends Controller
{
    /**
     * Lấy danh sách ID môn học đã được Admin duyệt cho giảng viên.
     */
    private function approvedSubjectIds()
    {
        return DB::table('subject_teacher')
            ->where('user_id', Auth::id())
            ->where('status', 'approved')
            ->select('subject_id');
    }

    /**
     * Kiểm tra chương có thuộc môn học được duyệt cho giảng viên không.
     */
    private function ensureChapterAccess(Chapter $chapter)
    {
        $hasAccess = DB::table('subject_teacher')
            ->where('user_id', Auth::id())
            ->where('subject_id', $chapter->subject_id)
            ->where('status', 'approved')
            ->exists();

        abort_unless($hasAccess, 403, 'Bạn không có quyền quản lý chương của môn học này.');
    }

    /**
     * Danh sách chương.
     */
    public function index()
    {
        $approvedSubjectIds = $this->approvedSubjectIds();

        $chapters = Chapter::with('subject')
            ->whereIn('subject_id', $approvedSubjectIds)
            ->orderBy('subject_id')
            ->orderBy('order')
            ->paginate(10);

        $subjects = Subject::where('is_active', true)
            ->whereIn('id', $approvedSubjectIds)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return Inertia::render('Teacher/Chapters/Index', [
            'chapters' => $chapters,
            'subjects' => $subjects,
        ]);
    }

    /**
     * Thêm chương.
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'order' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        Chapter::create($validated);

        return redirect()
            ->route('teacher.chapters.index')
            ->with('success', 'Thêm chương thành công!');
    }

    /**
     * Cập nhật chương.
     */
    public function update(Request $request, Chapter $chapter)
    {
        $this->ensureChapterAccess($chapter);

        $validated = $request->validate([
            'subject_id' => [
                'required',
                'integer',
                Rule::exists('subject_teacher', 'subject_id')
                    ->where(fn ($query) => $query
                        ->where('user_id', Auth::id())
                        ->where('status', 'approved')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'order' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        $chapter->update($validated);

        return redirect()
            ->route('teacher.chapters.index')
            ->with('success', 'Cập nhật chương thành công!');
    }

    /**
     * Xóa chương.
     */
    public function destroy(Chapter $chapter)
    {
        $this->ensureChapterAccess($chapter);

        if ($chapter->questions()->exists()) {
            return redirect()
                ->route('teacher.chapters.index')
                ->with('error', 'Không thể xóa chương đang có câu hỏi!');
        }

        $chapter->delete();

        return redirect()
            ->route('teacher.chapters.index')
            ->with('success', 'Xóa chương thành công!');
    }
}
