
<?php

use App\Http\Controllers\Admin\MajorController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherRegistrationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Teacher\ChapterController;
use App\Http\Controllers\Teacher\ExamController;
use App\Http\Controllers\Teacher\ExamStatisticController;
use App\Http\Controllers\Teacher\MajorRegistrationController;
use App\Http\Controllers\Teacher\QuestionController;
use App\Http\Controllers\Teacher\QuestionImportController;
use App\Http\Controllers\Teacher\QuestionWordImportController;

use App\Http\Controllers\Student\ExamController as StudentExamController;

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ==========================================
// TRANG CHỦ
// ==========================================

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return Inertia::render('Auth/Login', [
        'canResetPassword' => Route::has('password.request'),
        'status' => session('status'),
    ]);
})->name('home');

// ==========================================
// ĐIỀU HƯỚNG NGƯỜI DÙNG THEO VAI TRÒ
// ==========================================

Route::get('/dashboard', function () {
    $user = auth()->user();

    return match ($user->role) {
        'admin' => redirect()->route('admin.dashboard'),

        'teacher' => $user->account_status === 'approved'
            ? redirect()->route('teacher.dashboard')
            : redirect()->route('teacher.account-status'),

        default => redirect()->route('student.dashboard'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

// ==========================================
// TRANG TRẠNG THÁI TÀI KHOẢN GIẢNG VIÊN
// ==========================================

Route::get('/teacher/account-status', function () {
    $user = auth()->user();

    abort_unless($user->role === 'teacher', 403);

    return Inertia::render('Teacher/AccountStatus', [
        'accountStatus' => $user->account_status,
    ]);
})->middleware(['auth', 'verified'])->name('teacher.account-status');

// ==========================================
// KHU VỰC ADMIN
// ==========================================

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/', function () {
            return Inertia::render('Admin/Dashboard');
        })->name('dashboard');

        // Quản lý người dùng
        Route::resource('users', UserController::class)
            ->except(['create', 'edit', 'show']);

        Route::patch(
            'users/{user}/approve',
            [UserController::class, 'approveTeacher']
        )->name('users.approve');

        Route::patch(
            'users/{user}/reject',
            [UserController::class, 'rejectTeacher']
        )->name('users.reject');

        // Quản lý môn học
        Route::resource('subjects', SubjectController::class)
            ->except(['create', 'edit', 'show']);

        // Quản lý chuyên ngành
        Route::resource('majors', MajorController::class)
            ->except(['create', 'edit', 'show']);

        // Duyệt đăng ký chuyên ngành và môn học
        Route::get(
            '/teacher-registrations',
            [TeacherRegistrationController::class, 'index']
        )->name('teacher-registrations.index');

        Route::patch(
            '/teacher-registrations/majors/{id}/approve',
            [TeacherRegistrationController::class, 'approveMajor']
        )->name('teacher-registrations.majors.approve');

        Route::patch(
            '/teacher-registrations/majors/{id}/reject',
            [TeacherRegistrationController::class, 'rejectMajor']
        )->name('teacher-registrations.majors.reject');

        Route::patch(
            '/teacher-registrations/subjects/{id}/approve',
            [TeacherRegistrationController::class, 'approveSubject']
        )->name('teacher-registrations.subjects.approve');

        Route::patch(
            '/teacher-registrations/subjects/{id}/reject',
            [TeacherRegistrationController::class, 'rejectSubject']
        )->name('teacher-registrations.subjects.reject');
    });

// ==========================================
// KHU VỰC GIẢNG VIÊN
// ==========================================

Route::middleware(['auth', 'verified', 'role:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {

        Route::get('/', function () {
            return Inertia::render('Teacher/Dashboard');
        })->name('dashboard');

        // ----------------------------------
        // ĐĂNG KÝ CHUYÊN NGÀNH VÀ MÔN HỌC
        // ----------------------------------

        Route::get(
            '/major-registration',
            [MajorRegistrationController::class, 'index']
        )->name('major-registration.index');

        Route::post(
            '/major-registration',
            [MajorRegistrationController::class, 'store']
        )->name('major-registration.store');

        Route::post(
            '/major-registration/subjects',
            [MajorRegistrationController::class, 'storeSubject']
        )->name('major-registration.subjects.store');

        // ----------------------------------
        // QUẢN LÝ CHƯƠNG
        // ----------------------------------

        Route::resource('chapters', ChapterController::class)
            ->except(['create', 'edit', 'show']);

        // ----------------------------------
        // QUẢN LÝ ĐỀ THI
        // ----------------------------------

        // Xem thống kê kết quả và phân tích câu hỏi
        Route::get(
            '/exams/{exam}/statistics',
            [ExamStatisticController::class, 'index']
        )
            ->whereNumber('exam')
            ->name('exams.statistics');

        // Xuất báo cáo thống kê đề thi ra Excel
        Route::get(
            '/exams/{exam}/statistics/export',
            [ExamStatisticController::class, 'export']
        )
            ->whereNumber('exam')
            ->name('exams.statistics.export');

        // CRUD đề thi
        Route::resource('exams', ExamController::class);

        // Xuất bản, đóng hoặc mở lại đề thi
        Route::patch(
            '/exams/{id}/status',
            [ExamController::class, 'updateStatus']
        )->name('exams.status');

        // ----------------------------------
        // IMPORT CÂU HỎI EXCEL VÀ WORD
        // ----------------------------------

        Route::get(
            '/questions/import',
            [QuestionWordImportController::class, 'index']
        )->name('questions.import');

        Route::get(
            '/questions/import/template',
            [QuestionImportController::class, 'downloadTemplate']
        )->name('questions.import.template');

        Route::get(
            '/questions/import/word-template',
            [QuestionWordImportController::class, 'downloadTemplate']
        )->name('questions.import.word-template');

        Route::post(
            '/questions/import/preview',
            [QuestionImportController::class, 'preview']
        )->name('questions.import.preview');

        Route::post(
            '/questions/import/word/preview',
            [QuestionWordImportController::class, 'preview']
        )->name('questions.import.word.preview');

        Route::post(
            '/questions/import/confirm',
            [QuestionImportController::class, 'confirm']
        )->name('questions.import.confirm');

        // ----------------------------------
        // NGÂN HÀNG CÂU HỎI
        // ----------------------------------

        Route::resource('questions', QuestionController::class)
            ->except(['show']);
    });

// ==========================================
// KHU VỰC SINH VIÊN
// ==========================================

Route::middleware(['auth', 'verified', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {

        // Dashboard sinh viên
        Route::get('/', function () {
            return Inertia::render('Student/Dashboard');
        })->name('dashboard');

        // Danh sách đề thi đã xuất bản
        Route::get(
            '/exams',
            [StudentExamController::class, 'index']
        )->name('exams.index');

        // Lịch sử thi
        Route::get(
            '/history',
            [StudentExamController::class, 'history']
        )->name('history');

        // Chi tiết đề thi
        Route::get(
            '/exams/{id}',
            [StudentExamController::class, 'show']
        )
            ->whereNumber('id')
            ->name('exams.show');

        // Bắt đầu làm bài
        Route::post(
            '/exams/{id}/start',
            [StudentExamController::class, 'start']
        )
            ->whereNumber('id')
            ->name('exams.start');

        // Trang làm bài thi
        Route::get(
            '/attempts/{attempt}',
            [StudentExamController::class, 'attempt']
        )
            ->whereNumber('attempt')
            ->name('attempts.show');

        // Trang xem kết quả
        Route::get(
            '/attempts/{attempt}/result',
            [StudentExamController::class, 'result']
        )
            ->whereNumber('attempt')
            ->name('attempts.result');

        // Lưu đáp án
        Route::post(
            '/attempts/{attempt}/answers',
            [StudentExamController::class, 'saveAnswer']
        )
            ->whereNumber('attempt')
            ->name('attempts.answers.store');

        // Nộp bài và chấm điểm
        Route::post(
            '/attempts/{attempt}/submit',
            [StudentExamController::class, 'submit']
        )
            ->whereNumber('attempt')
            ->name('attempts.submit');
    });

// ==========================================
// QUẢN LÝ HỒ SƠ CÁ NHÂN
// ==========================================

Route::middleware('auth')->group(function () {

    Route::get(
        '/profile',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    Route::patch(
        '/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::delete(
        '/profile',
        [ProfileController::class, 'destroy']
    )->name('profile.destroy');
});

// ==========================================
// AUTHENTICATION
// ==========================================

require __DIR__.'/auth.php';
