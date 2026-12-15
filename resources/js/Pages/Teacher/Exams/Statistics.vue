
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    exam: {
        type: Object,
        default: () => ({
            id: null,
            title: '',
            subject_name: '',
            subject_code: '',
            duration_minutes: 0,
            total_score: 10,
            pass_score: null,
        }),
    },
    summary: {
        type: Object,
        default: () => ({
            total_attempts: 0,
            average_score: 0,
            highest_score: 0,
            lowest_score: 0,
            passed_count: 0,
            failed_count: 0,
            pass_rate: 0,
        }),
    },
    score_distribution: {
        type: Array,
        default: () => [],
    },
    students: {
        type: Array,
        default: () => [],
    },
    item_statistics: {
        type: Array,
        default: () => [],
    },
});

// Số lượt trả lời tối thiểu để hiển thị nhãn phân loại độ khó.
const MIN_ATTEMPTS_FOR_DIFFICULTY_LABEL = 30;

// Định dạng số thông thường.
const formatNumber = (value, digits = 2) => {
    if (value === null || value === undefined || value === '') {
        return '0';
    }

    const number = Number(value);

    if (!Number.isFinite(number)) return '0';

    return number.toLocaleString('vi-VN', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    });
};

// Định dạng số nhưng giữ nguyên trường hợp chưa có dữ liệu.
const formatNullableNumber = (value, digits = 2) => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const number = Number(value);

    if (!Number.isFinite(number)) return '—';

    return number.toLocaleString('vi-VN', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    });
};

// Định dạng ngày giờ.
const formatDateTime = (value) => {
    if (!value) return '—';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return '—';

    return date.toLocaleString('vi-VN');
};

// Định dạng thời gian làm bài.
const formatDuration = (seconds) => {
    const total = Math.max(0, Number(seconds) || 0);
    const minutes = Math.floor(total / 60);
    const remainingSeconds = total % 60;

    if (minutes <= 0) return `${remainingSeconds} giây`;

    return remainingSeconds > 0
        ? `${minutes} phút ${remainingSeconds} giây`
        : `${minutes} phút`;
};

// Tỷ lệ điểm của sinh viên.
const scorePercent = (score) => {
    const total = Number(props.exam.total_score) || 10;
    const value = Number(score) || 0;

    return Math.min(100, Math.max(0, (value / total) * 100));
};

// Phân bố điểm.
const distributionMax = () => {
    return Math.max(
        1,
        ...props.score_distribution.map(item => Number(item.count) || 0)
    );
};

const distributionHeight = (count) => {
    return Math.max(4, ((Number(count) || 0) / distributionMax()) * 100);
};

// Kiểm tra dữ liệu độ khó.
const hasDifficulty = (item) => {
    return (
        item.difficulty !== null &&
        item.difficulty !== undefined &&
        item.difficulty !== '' &&
        Number.isFinite(Number(item.difficulty))
    );
};

// Giá trị p được Controller trả về theo phần trăm 0–100.
const difficultyPercent = (value) => {
    if (value === null || value === undefined || value === '') {
        return 0;
    }

    const number = Number(value);

    if (!Number.isFinite(number)) return 0;

    return Math.max(0, Math.min(100, number));
};

// Giá trị D được biểu diễn theo khoảng -1 đến 1.
const discriminationPercent = (value) => {
    if (value === null || value === undefined || value === '') {
        return 0;
    }

    const number = Number(value);

    if (!Number.isFinite(number)) return 0;

    return Math.max(0, Math.min(100, number * 100));
};

// Kiểm tra số lượt trả lời câu hỏi.
const hasEnoughDifficultyData = (item) => {
    return Number(item.attempt_count) >= MIN_ATTEMPTS_FOR_DIFFICULTY_LABEL;
};

// Chuẩn hóa nhãn độ khó.
// Hỗ trợ cả mã tiếng Anh và nhãn tiếng Việt từ Controller.
const difficultyLabel = (level) => {
    const labels = {
        very_easy: 'Rất dễ',
        easy: 'Dễ',
        medium: 'Trung bình',
        hard: 'Khó',
        very_hard: 'Rất khó',

        'Rất dễ': 'Rất dễ',
        'Dễ': 'Dễ',
        'Trung bình': 'Trung bình',
        'Khó': 'Khó',
        'Rất khó': 'Rất khó',
    };

    return labels[level] ?? level ?? 'Chưa xác định';
};

// Nhãn độ khó có xét số lượng mẫu.
const displayedDifficultyLabel = (item) => {
    if (!hasEnoughDifficultyData(item)) {
        return 'Chưa đủ mẫu đánh giá';
    }

    return difficultyLabel(item.difficulty_level);
};

// Màu độ khó.
const difficultyClass = (item) => {
    if (!hasEnoughDifficultyData(item)) {
        return 'bg-amber-100 text-amber-700';
    }

    const level = difficultyLabel(item.difficulty_level);

    const classes = {
        'Rất dễ': 'bg-emerald-100 text-emerald-700',
        'Dễ': 'bg-sky-100 text-sky-700',
        'Trung bình': 'bg-amber-100 text-amber-700',
        'Khó': 'bg-orange-100 text-orange-700',
        'Rất khó': 'bg-rose-100 text-rose-700',
    };

    return classes[level] ?? 'bg-slate-100 text-slate-600';
};

// Màu độ phân biệt.
const discriminationClass = (value) => {
    if (value === null || value === undefined || value === '') {
        return 'bg-slate-100 text-slate-600';
    }

    const number = Number(value);

    if (!Number.isFinite(number)) {
        return 'bg-slate-100 text-slate-600';
    }

    if (number >= 0.4) return 'bg-emerald-100 text-emerald-700';
    if (number >= 0.3) return 'bg-sky-100 text-sky-700';
    if (number >= 0.2) return 'bg-amber-100 text-amber-700';

    return 'bg-rose-100 text-rose-700';
};

// Kiểm tra D có dữ liệu hay chưa.
const hasDiscrimination = (item) => {
    return (
        item.discrimination !== null &&
        item.discrimination !== undefined &&
        item.discrimination !== '' &&
        Number.isFinite(Number(item.discrimination))
    );
};

// Trạng thái bài thi.
const statusLabel = (status) => {
    const labels = {
        submitted: 'Đã nộp bài',
        expired: 'Hết giờ',
    };

    return labels[status] ?? status ?? 'Không xác định';
};

const statusClass = (status) => {
    return status === 'expired'
        ? 'bg-amber-100 text-amber-700'
        : 'bg-emerald-100 text-emerald-700';
};

// Tỷ lệ trả lời đúng.
const correctRate = (item) => {
    const attempts = Number(item.attempt_count) || 0;

    if (attempts <= 0) return 0;

    const correct = Number(item.correct_count) || 0;

    return (correct / attempts) * 100;
};
</script>

<template>
    <Head :title="`Thống kê - ${exam.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <p class="text-sm font-medium text-violet-500">
                    Không gian giảng viên
                </p>
                <h2 class="mt-1 text-2xl font-bold text-slate-800">
                    Thống kê kết quả thi
                </h2>
            </div>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-7xl space-y-7 px-4 sm:px-6 lg:px-8">

                <!-- Tiêu đề và nút xuất Excel -->
                <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                    <div>
                        <Link
                            :href="route('teacher.exams.index')"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-violet-600 transition hover:text-violet-800"
                        >
                            ← Quay lại danh sách đề thi
                        </Link>

                        <h1 class="mt-3 text-3xl font-extrabold text-slate-800">
                            Phân tích kết quả 📊
                        </h1>

                        <p class="mt-2 text-sm text-slate-500">
                            Theo dõi kết quả và đánh giá chất lượng câu hỏi của đề thi.
                        </p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <!-- Xuất báo cáo Excel -->
                        <a
                            :href="route('teacher.exams.statistics.export', exam.id)"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 px-5 py-3 text-sm font-bold text-white shadow-md shadow-emerald-200 transition hover:-translate-y-0.5 hover:from-emerald-600 hover:to-teal-600"
                        >
                            <span class="text-lg">📥</span>
                            Xuất báo cáo Excel
                        </a>

                        <!-- Mã đề thi -->
                        <div class="rounded-2xl border border-violet-100 bg-white px-5 py-3 shadow-sm">
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                                Mã đề thi
                            </p>
                            <p class="mt-1 text-xl font-extrabold text-violet-600">
                                #{{ exam.id }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Thông tin đề thi -->
                <div class="overflow-hidden rounded-3xl border border-violet-100 bg-white shadow-sm">
                    <div class="bg-gradient-to-r from-violet-500 to-indigo-500 px-6 py-5 text-white">
                        <p class="text-sm font-medium text-violet-100">
                            THÔNG TIN ĐỀ THI
                        </p>
                        <h2 class="mt-2 text-xl font-bold">
                            {{ exam.title }}
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p class="text-xs font-medium uppercase text-slate-400">Môn học</p>
                            <p class="mt-2 font-semibold text-slate-700">
                                {{ exam.subject_name || 'Chưa xác định' }}
                            </p>
                            <p class="mt-1 text-xs text-slate-400">
                                {{ exam.subject_code || '' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium uppercase text-slate-400">Thời gian làm bài</p>
                            <p class="mt-2 font-semibold text-slate-700">
                                {{ exam.duration_minutes }} phút
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium uppercase text-slate-400">Tổng điểm</p>
                            <p class="mt-2 font-semibold text-slate-700">
                                {{ formatNumber(exam.total_score) }} điểm
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium uppercase text-slate-400">Điểm đạt</p>
                            <p class="mt-2 font-semibold text-slate-700">
                                {{ exam.pass_score !== null
                                    ? `${formatNumber(exam.pass_score)} điểm`
                                    : 'Chưa thiết lập' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Thẻ tổng quan -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-3xl border border-sky-100 bg-sky-50 p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-sky-700">Tổng lượt thi</p>
                            <span class="text-2xl">👥</span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold text-sky-800">
                            {{ summary.total_attempts ?? 0 }}
                        </p>
                        <p class="mt-1 text-xs text-sky-600">Lượt thi đã hoàn thành</p>
                    </div>

                    <div class="rounded-3xl border border-violet-100 bg-violet-50 p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-violet-700">Điểm trung bình</p>
                            <span class="text-2xl">📈</span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold text-violet-800">
                            {{ formatNumber(summary.average_score) }}
                        </p>
                        <p class="mt-1 text-xs text-violet-600">
                            Trên {{ formatNumber(exam.total_score) }} điểm
                        </p>
                    </div>

                    <div class="rounded-3xl border border-emerald-100 bg-emerald-50 p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-emerald-700">Điểm cao nhất</p>
                            <span class="text-2xl">🏆</span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold text-emerald-800">
                            {{ formatNumber(summary.highest_score) }}
                        </p>
                        <p class="mt-1 text-xs text-emerald-600">Thành tích tốt nhất</p>
                    </div>

                    <div class="rounded-3xl border border-orange-100 bg-orange-50 p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-orange-700">Điểm thấp nhất</p>
                            <span class="text-2xl">📝</span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold text-orange-800">
                            {{ formatNumber(summary.lowest_score) }}
                        </p>
                        <p class="mt-1 text-xs text-orange-600">
                            Trong các lượt thi hoàn thành
                        </p>
                    </div>
                </div>

                <!-- Tỷ lệ đạt -->
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                    <div class="rounded-3xl border border-emerald-100 bg-white p-6 shadow-sm lg:col-span-2">
                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">
                                    Kết quả đạt và không đạt
                                </h3>
                                <p class="mt-1 text-sm text-slate-500">
                                    Thống kê theo ngưỡng điểm đạt của đề thi.
                                </p>
                            </div>

                            <span class="rounded-full bg-emerald-100 px-4 py-2 text-sm font-bold text-emerald-700">
                                {{ formatNumber(summary.pass_rate, 1) }}% đạt
                            </span>
                        </div>

                        <div class="mt-6 h-5 overflow-hidden rounded-full bg-rose-100">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 transition-all"
                                :style="{ width: `${Math.min(100, Math.max(0, Number(summary.pass_rate) || 0))}%` }"
                            ></div>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-4">
                            <div class="rounded-2xl bg-emerald-50 p-4">
                                <p class="text-sm font-medium text-emerald-700">Số lượt đạt</p>
                                <p class="mt-2 text-2xl font-extrabold text-emerald-800">
                                    {{ summary.passed_count ?? 0 }}
                                </p>
                            </div>

                            <div class="rounded-2xl bg-rose-50 p-4">
                                <p class="text-sm font-medium text-rose-700">Số lượt không đạt</p>
                                <p class="mt-2 text-2xl font-extrabold text-rose-800">
                                    {{ summary.failed_count ?? 0 }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-amber-100 bg-amber-50 p-6">
                        <div class="text-3xl">💡</div>
                        <h3 class="mt-3 font-bold text-amber-900">Gợi ý đánh giá</h3>
                        <p class="mt-2 text-sm leading-6 text-amber-800">
                            Giảng viên có thể dựa vào điểm trung bình, tỷ lệ đạt
                            và các chỉ số phân tích câu hỏi để điều chỉnh ngân hàng
                            câu hỏi, độ khó và nội dung ôn tập.
                        </p>
                    </div>
                </div>

                <!-- Phân bố điểm -->
                <div class="rounded-3xl border border-sky-100 bg-white p-6 shadow-sm">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">Phân bố điểm thi 📊</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Số lượt thi tương ứng với từng khoảng điểm.
                        </p>
                    </div>

                    <div v-if="score_distribution.length" class="mt-8">
                        <div class="flex h-64 items-end justify-around gap-3 border-b border-l border-slate-200 px-3 pb-0 pt-4 sm:gap-5">
                            <div
                                v-for="(item, index) in score_distribution"
                                :key="index"
                                class="flex h-full min-w-0 flex-1 flex-col items-center justify-end"
                            >
                                <span class="mb-2 text-xs font-bold text-slate-600">
                                    {{ item.count }}
                                </span>

                                <div
                                    class="w-full max-w-16 rounded-t-xl bg-gradient-to-t from-sky-400 to-violet-400 transition-all hover:from-violet-500 hover:to-pink-400"
                                    :style="{ height: `${distributionHeight(item.count)}%` }"
                                    :title="`${item.label}: ${item.count} lượt`"
                                ></div>

                                <span class="mt-3 max-w-full truncate text-center text-xs font-medium text-slate-500">
                                    {{ item.label }}
                                </span>
                            </div>
                        </div>
                        <p class="mt-4 text-center text-xs text-slate-400">Khoảng điểm</p>
                    </div>

                    <div v-else class="py-12 text-center">
                        <span class="text-4xl">📊</span>
                        <p class="mt-3 text-sm text-slate-500">
                            Chưa có dữ liệu phân bố điểm.
                        </p>
                    </div>
                </div>

                <!-- Danh sách sinh viên -->
                <div class="overflow-hidden rounded-3xl border border-violet-100 bg-white shadow-sm">
                    <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">Kết quả từng sinh viên</h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Danh sách các lượt thi đã hoàn thành.
                            </p>
                        </div>
                        <span class="w-fit rounded-full bg-violet-100 px-3 py-1.5 text-sm font-semibold text-violet-700">
                            {{ students.length }} lượt thi
                        </span>
                    </div>

                    <div v-if="students.length" class="overflow-x-auto">
                        <table class="w-full min-w-[1000px]">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-6 py-4">Sinh viên</th>
                                    <th class="px-6 py-4 text-center">Mã đề</th>
                                    <th class="px-6 py-4 text-center">Điểm</th>
                                    <th class="px-6 py-4 text-center">Trạng thái</th>
                                    <th class="px-6 py-4 text-center">Thời gian làm</th>
                                    <th class="px-6 py-4 text-center">Thời điểm nộp</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="student in students"
                                    :key="student.attempt_id"
                                    class="transition hover:bg-violet-50/40"
                                >
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-slate-800">{{ student.student_name }}</p>
                                        <p class="mt-1 text-xs text-slate-400">{{ student.student_email }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="rounded-lg bg-sky-100 px-3 py-1.5 text-sm font-semibold text-sky-700">
                                            {{ student.variant_code || '—' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <p class="font-bold text-violet-700">
                                            {{ formatNumber(student.score) }}
                                            <span class="text-xs font-normal text-slate-400">
                                                / {{ formatNumber(exam.total_score) }}
                                            </span>
                                        </p>
                                        <div class="mx-auto mt-2 h-1.5 w-20 overflow-hidden rounded-full bg-slate-100">
                                            <div
                                                class="h-full rounded-full bg-violet-400"
                                                :style="{ width: `${scorePercent(student.score)}%` }"
                                            ></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span
                                            class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold"
                                            :class="statusClass(student.status)"
                                        >
                                            {{ statusLabel(student.status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center text-sm text-slate-600">
                                        {{ student.duration_text || formatDuration(student.duration_seconds) }}
                                    </td>
                                    <td class="px-6 py-4 text-center text-sm text-slate-500">
                                        {{ formatDateTime(student.submitted_at) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="px-6 py-14 text-center">
                        <div class="text-4xl">👨‍🎓</div>
                        <h4 class="mt-4 font-bold text-slate-700">Chưa có lượt thi hoàn thành</h4>
                        <p class="mt-2 text-sm text-slate-500">
                            Kết quả sinh viên sẽ xuất hiện tại đây sau khi có bài thi được nộp.
                        </p>
                    </div>
                </div>

                <!-- Phân tích câu hỏi -->
                <div class="overflow-hidden rounded-3xl border border-emerald-100 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-6 py-5">
                        <h3 class="text-lg font-bold text-slate-800">
                            Phân tích chất lượng câu hỏi 🔎
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Đánh giá độ khó và độ phân biệt của từng câu hỏi trong đề thi.
                        </p>
                    </div>

                    <!-- Cảnh báo mẫu nhỏ -->
                    <div
                        v-if="summary.total_attempts < MIN_ATTEMPTS_FOR_DIFFICULTY_LABEL && summary.total_attempts > 0"
                        class="mx-5 mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4"
                    >
                        <div class="flex items-start gap-3">
                            <span class="text-xl">⚠️</span>
                            <div>
                                <p class="font-bold text-amber-800">
                                    Số lượt thi hiện tại chưa đủ để đánh giá ổn định
                                </p>
                                <p class="mt-1 text-sm leading-6 text-amber-700">
                                    Hiện có {{ summary.total_attempts }} lượt thi.
                                    Hệ thống chỉ hiển thị tỷ lệ trả lời đúng p để tham khảo;
                                    nhãn phân loại độ khó chỉ xuất hiện khi câu hỏi có ít nhất
                                    {{ MIN_ATTEMPTS_FOR_DIFFICULTY_LABEL }} lượt trả lời.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div v-if="item_statistics.length" class="overflow-x-auto">
                        <table class="w-full min-w-[1350px]">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-4">Câu hỏi</th>
                                    <th class="px-5 py-4 text-center">Chương</th>
                                    <th class="px-5 py-4 text-center">Bloom</th>
                                    <th class="px-5 py-4 text-center">Lượt đúng</th>
                                    <th class="px-5 py-4 text-center">Độ khó (p)</th>
                                    <th class="px-5 py-4 text-center">Độ phân biệt (D)</th>
                                    <th class="px-5 py-4 text-center">
                                        Điểm đạt TB / Điểm tối đa TB
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="(item, index) in item_statistics"
                                    :key="item.question_id"
                                    class="align-top transition hover:bg-emerald-50/30"
                                >
                                    <td class="max-w-sm px-5 py-4">
                                        <p class="text-xs font-bold text-violet-500">
                                            Câu {{ index + 1 }} · #{{ item.question_id }}
                                        </p>
                                        <p class="mt-2 line-clamp-3 text-sm font-medium leading-6 text-slate-700">
                                            {{ item.content }}
                                        </p>
                                        <p class="mt-2 text-xs text-slate-400">
                                            {{ item.type === 'multiple_choice' ? 'Nhiều đáp án' : 'Một đáp án' }}
                                        </p>
                                    </td>

                                    <td class="px-5 py-4 text-center text-sm text-slate-600">
                                        {{ item.chapter || '—' }}
                                    </td>

                                    <td class="px-5 py-4 text-center text-sm text-slate-600">
                                        {{ item.bloom_level || '—' }}
                                    </td>

                                    <td class="px-5 py-4 text-center">
                                        <p class="font-bold text-slate-700">
                                            {{ item.correct_count ?? 0 }}/{{ item.attempt_count ?? 0 }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ formatNumber(correctRate(item), 1) }}%
                                        </p>
                                    </td>

                                    <!-- Độ khó -->
                                    <td class="px-5 py-4 text-center">
                                        <span
                                            class="inline-block max-w-40 rounded-full px-3 py-1.5 text-xs font-bold"
                                            :class="difficultyClass(item)"
                                        >
                                            {{ displayedDifficultyLabel(item) }}
                                        </span>

                                        <p class="mt-2 text-sm font-bold text-slate-700">
                                            {{ hasDifficulty(item)
                                                ? formatNumber(difficultyPercent(item.difficulty) / 100, 2)
                                                : '—' }}
                                        </p>

                                        <div class="mx-auto mt-2 h-1.5 w-20 overflow-hidden rounded-full bg-slate-100">
                                            <div
                                                class="h-full rounded-full bg-sky-400"
                                                :style="{ width: `${difficultyPercent(item.difficulty)}%` }"
                                            ></div>
                                        </div>

                                        <p
                                            v-if="!hasEnoughDifficultyData(item)"
                                            class="mt-2 max-w-40 text-xs leading-5 text-amber-600"
                                        >
                                            Cần ít nhất {{ MIN_ATTEMPTS_FOR_DIFFICULTY_LABEL }} lượt trả lời để phân loại.
                                        </p>
                                    </td>

                                    <!-- Độ phân biệt -->
                                    <td class="px-5 py-4 text-center">
                                        <template v-if="hasDiscrimination(item)">
                                            <span
                                                class="rounded-full px-3 py-1.5 text-xs font-bold"
                                                :class="discriminationClass(item.discrimination)"
                                            >
                                                {{ formatNullableNumber(item.discrimination, 2) }}
                                            </span>
                                            <div class="mx-auto mt-2 h-1.5 w-20 overflow-hidden rounded-full bg-slate-100">
                                                <div
                                                    class="h-full rounded-full bg-emerald-400"
                                                    :style="{ width: `${discriminationPercent(item.discrimination)}%` }"
                                                ></div>
                                            </div>
                                        </template>

                                        <template v-else>
                                            <span class="inline-block whitespace-nowrap rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-500">
                                                Chưa đủ dữ liệu
                                            </span>
                                            <p class="mt-2 max-w-40 text-xs leading-5 text-slate-400">
                                                {{ item.discrimination_note || 'Cần thêm lượt thi để tính chỉ số D.' }}
                                            </p>
                                        </template>
                                    </td>

                                    <!-- Điểm đạt trung bình / điểm tối đa trung bình -->
                                    <td class="px-5 py-4 text-center">
                                        <p class="font-bold text-slate-700">
                                            {{ formatNumber(item.average_score_awarded) }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            / {{ formatNumber(item.average_max_score) }}
                                        </p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="px-6 py-14 text-center">
                        <div class="text-4xl">🔎</div>
                        <h4 class="mt-4 font-bold text-slate-700">
                            Chưa có dữ liệu phân tích câu hỏi
                        </h4>
                        <p class="mt-2 text-sm text-slate-500">
                            Cần có lượt thi hoàn thành để hệ thống tính toán các chỉ số thống kê.
                        </p>
                    </div>

                    <!-- Giải thích chỉ số -->
                    <div class="grid grid-cols-1 gap-4 border-t border-slate-100 bg-slate-50 p-6 md:grid-cols-2">
                        <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
                            <h4 class="font-bold text-sky-800">Độ khó (p)</h4>
                            <p class="mt-2 text-sm leading-6 text-sky-700">
                                Tỷ lệ sinh viên trả lời đúng câu hỏi. p càng cao thì tỷ lệ trả lời đúng càng lớn.
                                Hệ thống chỉ phân loại dễ, trung bình hoặc khó khi có ít nhất
                                {{ MIN_ATTEMPTS_FOR_DIFFICULTY_LABEL }} lượt trả lời cho câu hỏi.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                            <h4 class="font-bold text-emerald-800">Độ phân biệt (D)</h4>
                            <p class="mt-2 text-sm leading-6 text-emerald-700">
                                So sánh tỷ lệ trả lời đúng giữa nhóm điểm cao và nhóm điểm thấp.
                                Giá trị càng lớn thì câu hỏi càng có khả năng phân biệt trình độ sinh viên.
                                Chỉ số này chỉ được tính khi có đủ dữ liệu để hình thành hai nhóm so sánh.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="pb-3 text-center text-xs text-slate-400">
                    ✨ EduExam – Hệ thống thi trắc nghiệm trực tuyến
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
S