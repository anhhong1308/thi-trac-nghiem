
<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    attempt: {
        type: Object,
        required: true,
    },
    exam: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    questions: {
        type: Array,
        default: () => [],
    },
});

const scorePercent = computed(() => {
    return Math.min(100, Math.max(0, Number(props.summary.percentage || 0)));
});

const performanceMessage = computed(() => {
    const percentage = scorePercent.value;

    if (percentage >= 90) return 'Xuất sắc! Bạn đã hoàn thành rất tốt.';
    if (percentage >= 80) return 'Rất tốt! Hãy tiếp tục phát huy nhé.';
    if (percentage >= 65) return 'Khá tốt! Bạn đang có tiến bộ.';
    if (percentage >= 50) return 'Đạt yêu cầu. Hãy cố gắng hơn nhé.';
    return 'Đừng nản lòng, hãy ôn tập và thử lại nhé!';
});

const submissionReason = computed(() => {
    switch (props.attempt.submission_reason) {
        case 'tab_hidden':
            return {
                label: 'Tự động nộp do rời tab thi',
                description: 'Hệ thống ghi nhận trình duyệt đã chuyển khỏi tab thi và tự động kết thúc lượt thi.',
                class: 'border-amber-200 bg-amber-50 text-amber-800',
                icon: '⚠️',
            };

        case 'time_expired':
            return {
                label: 'Tự động nộp do hết giờ',
                description: 'Thời gian làm bài đã kết thúc. Hệ thống tự động nộp và chấm điểm bài thi.',
                class: 'border-orange-200 bg-orange-50 text-orange-800',
                icon: '⏰',
            };

        case 'manual':
            return {
                label: 'Sinh viên chủ động nộp bài',
                description: 'Bạn đã chủ động hoàn thành và nộp bài thi.',
                class: 'border-emerald-200 bg-emerald-50 text-emerald-800',
                icon: '✓',
            };

        default:
            return {
                label: props.attempt.status === 'expired'
                    ? 'Lượt thi đã hết giờ'
                    : 'Lượt thi đã kết thúc',
                description: 'Không có thông tin chi tiết về lý do kết thúc lượt thi.',
                class: 'border-slate-200 bg-slate-50 text-slate-700',
                icon: 'ℹ️',
            };
    }
});

const formatDate = (value) => {
    if (!value) return 'Không có dữ liệu';

    return new Date(value).toLocaleString('vi-VN', {
        hour: '2-digit',
        minute: '2-digit',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
};

const formatDuration = (seconds) => {
    const total = Math.max(0, Number(seconds || 0));
    const minutes = Math.floor(total / 60);
    const remainingSeconds = total % 60;

    if (minutes < 60) {
        return `${minutes} phút ${remainingSeconds} giây`;
    }

    const hours = Math.floor(minutes / 60);
    const remainingMinutes = minutes % 60;

    return `${hours} giờ ${remainingMinutes} phút`;
};

const isSelected = (question, optionId) => {
    return (question.selected_option_ids || []).includes(optionId);
};

const getQuestionStatus = (question) => {
    if (question.is_unanswered) return 'unanswered';
    return question.is_correct ? 'correct' : 'incorrect';
};

const getQuestionStatusText = (question) => {
    const status = getQuestionStatus(question);

    if (status === 'correct') return 'Trả lời đúng';
    if (status === 'incorrect') return 'Trả lời sai';
    return 'Chưa trả lời';
};

const getQuestionStatusClass = (question) => {
    const status = getQuestionStatus(question);

    if (status === 'correct') {
        return 'bg-emerald-100 text-emerald-700';
    }

    if (status === 'incorrect') {
        return 'bg-rose-100 text-rose-700';
    }

    return 'bg-amber-100 text-amber-700';
};

const getOptionClass = (question, option) => {
    const selected = isSelected(question, option.id);

    if (option.is_correct) {
        return 'border-emerald-300 bg-emerald-50 text-emerald-800';
    }

    if (selected && !option.is_correct) {
        return 'border-rose-300 bg-rose-50 text-rose-800';
    }

    return 'border-slate-200 bg-white text-slate-700';
};
</script>

<template>
    <Head title="Kết quả bài thi" />

    <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-5xl">

            <!-- Nút quay lại -->
            <div class="mb-6 flex items-center justify-between">
                <Link
                    :href="route('student.exams.index')"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-sky-300 hover:text-sky-700"
                >
                    <span>←</span>
                    Danh sách đề thi
                </Link>

                <span
                    class="rounded-full px-4 py-2 text-xs font-bold"
                    :class="attempt.status === 'expired'
                        ? 'bg-amber-100 text-amber-700'
                        : 'bg-emerald-100 text-emerald-700'"
                >
                    {{ attempt.status === 'expired' ? 'Đã hết giờ' : 'Đã nộp bài' }}
                </span>
            </div>

            <!-- Tiêu đề -->
            <div class="mb-7 overflow-hidden rounded-3xl bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500 p-7 text-white shadow-lg sm:p-10">
                <div class="mb-3 inline-flex rounded-full bg-white/20 px-4 py-1.5 text-xs font-bold tracking-wide">
                    EDU EXAM · KẾT QUẢ BÀI THI
                </div>

                <h1 class="text-2xl font-extrabold sm:text-3xl">
                    {{ exam.title }}
                </h1>

                <p class="mt-2 text-sm text-white/85">
                    {{ exam.subject?.name || 'Chưa xác định môn học' }}
                </p>

                <p class="mt-5 max-w-2xl text-sm leading-6 text-white/85">
                    {{ performanceMessage }}
                </p>
            </div>

            <!-- Điểm số -->
            <div class="mb-6 grid gap-5 md:grid-cols-2">

                <div class="rounded-3xl border border-sky-100 bg-white p-6 shadow-sm">
                    <p class="text-sm font-semibold text-slate-500">
                        Tổng điểm đạt được
                    </p>

                    <div class="mt-3 flex items-end gap-2">
                        <span class="text-5xl font-black tracking-tight text-sky-600">
                            {{ Number(summary.score).toFixed(2) }}
                        </span>

                        <span class="mb-1 text-lg font-semibold text-slate-400">
                            / {{ Number(summary.total_score).toFixed(2) }}
                        </span>
                    </div>

                    <div class="mt-5 h-3 overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-sky-400 to-violet-500 transition-all duration-700"
                            :style="{ width: `${scorePercent}%` }"
                        ></div>
                    </div>

                    <div class="mt-2 flex justify-between text-xs font-medium text-slate-400">
                        <span>Tỷ lệ điểm</span>
                        <span class="font-bold text-sky-600">
                            {{ scorePercent.toFixed(1) }}%
                        </span>
                    </div>
                </div>

                <div class="rounded-3xl border border-violet-100 bg-white p-6 shadow-sm">
                    <p class="text-sm font-semibold text-slate-500">
                        Thông tin lượt thi
                    </p>

                    <div class="mt-5 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-slate-500">Thời gian làm bài</span>
                            <span class="text-sm font-bold text-slate-800">
                                {{ formatDuration(attempt.duration_seconds) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-slate-500">Bắt đầu lúc</span>
                            <span class="text-right text-sm font-bold text-slate-800">
                                {{ formatDate(attempt.started_at) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-slate-500">Nộp bài lúc</span>
                            <span class="text-right text-sm font-bold text-slate-800">
                                {{ formatDate(attempt.submitted_at) }}
                            </span>
                        </div>
                    </div>

                    <!-- Lý do kết thúc lượt thi -->
                    <div
                        class="mt-5 rounded-2xl border p-4"
                        :class="submissionReason.class"
                    >
                        <div class="flex items-start gap-3">
                            <span class="text-xl">
                                {{ submissionReason.icon }}
                            </span>

                            <div>
                                <p class="text-sm font-extrabold">
                                    {{ submissionReason.label }}
                                </p>

                                <p class="mt-1 text-xs leading-5 opacity-90">
                                    {{ submissionReason.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Thống kê câu hỏi -->
            <div class="mb-8">
                <h2 class="mb-4 text-lg font-extrabold text-slate-800">
                    Thống kê kết quả
                </h2>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">

                    <div class="rounded-2xl border border-sky-100 bg-sky-50 p-5">
                        <p class="text-xs font-semibold text-sky-600">Tổng số câu</p>
                        <p class="mt-2 text-3xl font-black text-sky-700">
                            {{ summary.total_questions }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
                        <p class="text-xs font-semibold text-emerald-600">Câu đúng</p>
                        <p class="mt-2 text-3xl font-black text-emerald-700">
                            {{ summary.correct_count }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-rose-100 bg-rose-50 p-5">
                        <p class="text-xs font-semibold text-rose-600">Câu sai</p>
                        <p class="mt-2 text-3xl font-black text-rose-700">
                            {{ summary.incorrect_count }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-amber-100 bg-amber-50 p-5">
                        <p class="text-xs font-semibold text-amber-600">Bỏ trống</p>
                        <p class="mt-2 text-3xl font-black text-amber-700">
                            {{ summary.unanswered_count }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Thanh phân bố câu trả lời -->
            <div class="mb-8 rounded-3xl border border-slate-100 bg-white p-6 shadow-sm">
                <h2 class="mb-5 font-extrabold text-slate-800">
                    Phân bố câu trả lời
                </h2>

                <div class="flex h-4 overflow-hidden rounded-full bg-slate-100">
                    <div
                        class="bg-emerald-400 transition-all"
                        :style="{
                            width: `${summary.total_questions
                                ? summary.correct_count / summary.total_questions * 100
                                : 0}%`
                        }"
                    ></div>

                    <div
                        class="bg-rose-400 transition-all"
                        :style="{
                            width: `${summary.total_questions
                                ? summary.incorrect_count / summary.total_questions * 100
                                : 0}%`
                        }"
                    ></div>

                    <div
                        class="bg-amber-300 transition-all"
                        :style="{
                            width: `${summary.total_questions
                                ? summary.unanswered_count / summary.total_questions * 100
                                : 0}%`
                        }"
                    ></div>
                </div>

                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-xs font-semibold text-slate-500">
                    <span class="inline-flex items-center gap-2">
                        <span class="h-3 w-3 rounded-full bg-emerald-400"></span>
                        Đúng
                    </span>

                    <span class="inline-flex items-center gap-2">
                        <span class="h-3 w-3 rounded-full bg-rose-400"></span>
                        Sai
                    </span>

                    <span class="inline-flex items-center gap-2">
                        <span class="h-3 w-3 rounded-full bg-amber-300"></span>
                        Bỏ trống
                    </span>
                </div>
            </div>

            <!-- Chi tiết câu hỏi -->
            <div class="mb-6">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-800">
                            Chi tiết bài làm
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Xem lại đáp án của bạn và đáp án chính xác.
                        </p>
                    </div>

                    <span class="rounded-full bg-violet-100 px-4 py-2 text-xs font-bold text-violet-700">
                        {{ questions.length }} câu hỏi
                    </span>
                </div>

                <div class="space-y-5">
                    <div
                        v-for="question in questions"
                        :key="question.id"
                        class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm"
                    >
                        <!-- Đầu câu hỏi -->
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-4 sm:px-6">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-100 text-sm font-black text-sky-700">
                                    {{ question.position }}
                                </span>

                                <span class="font-bold text-slate-800">
                                    Câu {{ question.position }}
                                </span>
                            </div>

                            <span
                                class="rounded-full px-3 py-1.5 text-xs font-bold"
                                :class="getQuestionStatusClass(question)"
                            >
                                {{ getQuestionStatusText(question) }}
                            </span>
                        </div>

                        <!-- Nội dung -->
                        <div class="p-5 sm:p-6">
                            <div class="whitespace-pre-line text-sm font-semibold leading-7 text-slate-800">
                                {{ question.content }}
                            </div>

                            <!-- Danh sách phương án -->
                            <div class="mt-5 space-y-3">
                                <div
                                    v-for="(option, index) in question.options"
                                    :key="option.id"
                                    class="flex items-start gap-3 rounded-2xl border p-4"
                                    :class="getOptionClass(question, option)"
                                >
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/80 text-xs font-black">
                                        {{ String.fromCharCode(65 + index) }}
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <p class="whitespace-pre-line text-sm leading-6">
                                            {{ option.content }}
                                        </p>

                                        <div class="mt-1 flex flex-wrap gap-2">
                                            <span
                                                v-if="isSelected(question, option.id)"
                                                class="text-xs font-bold"
                                            >
                                                Bạn đã chọn
                                            </span>

                                            <span
                                                v-if="option.is_correct"
                                                class="text-xs font-bold text-emerald-700"
                                            >
                                                Đáp án đúng
                                            </span>
                                        </div>
                                    </div>

                                    <span
                                        v-if="option.is_correct"
                                        class="text-lg font-black text-emerald-600"
                                    >
                                        ✓
                                    </span>

                                    <span
                                        v-else-if="isSelected(question, option.id)"
                                        class="text-lg font-black text-rose-500"
                                    >
                                        ✕
                                    </span>
                                </div>
                            </div>

                            <!-- Điểm câu hỏi -->
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
                                <span class="text-xs text-slate-500">
                                    Điểm câu hỏi
                                </span>

                                <span class="text-sm font-extrabold text-slate-800">
                                    {{ Number(question.score_awarded).toFixed(2) }}
                                    /
                                    {{ Number(question.score).toFixed(2) }}
                                </span>
                            </div>

                            <!-- Giải thích -->
                            <div
                                v-if="question.explanation"
                                class="mt-4 rounded-2xl border border-sky-100 bg-sky-50 p-4"
                            >
                                <p class="mb-1 text-xs font-extrabold text-sky-700">
                                    GIẢI THÍCH
                                </p>

                                <p class="whitespace-pre-line text-sm leading-6 text-slate-700">
                                    {{ question.explanation }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cuối trang -->
            <div class="mt-8 rounded-3xl border border-violet-100 bg-gradient-to-r from-violet-50 to-sky-50 p-6 text-center sm:p-8">
                <div class="text-3xl">🎓</div>

                <h2 class="mt-3 text-lg font-extrabold text-slate-800">
                    Hoàn thành bài thi!
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Cảm ơn bạn đã tham gia kỳ thi trên hệ thống EduExam.
                </p>

                <Link
                    :href="route('student.exams.index')"
                    class="mt-5 inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-sky-500 to-violet-500 px-7 py-3 text-sm font-bold text-white shadow-md transition hover:-translate-y-0.5 hover:shadow-lg"
                >
                    Quay lại danh sách đề thi
                </Link>
            </div>

        </div>
    </div>
</template>
