
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    exam: {
        type: Object,
        required: true,
    },
    attempts: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            total: 0,
            in_progress: 0,
            submitted: 0,
            expired: 0,
            events: 0,
            auto_submitted: 0,
            tab_hidden_submissions: 0,
            time_expired_submissions: 0,
        }),
    },
});

const search = ref('');
const statusFilter = ref('all');
const warningFilter = ref('all');
const expandedAttempts = ref([]);
const refreshing = ref(false);

const statusLabels = {
    in_progress: 'Đang làm bài',
    submitted: 'Đã nộp bài',
    expired: 'Hết thời gian',
};

const statusClasses = {
    in_progress: 'bg-blue-100 text-blue-700',
    submitted: 'bg-emerald-100 text-emerald-700',
    expired: 'bg-rose-100 text-rose-700',
};

const eventClasses = {
    tab_hidden: 'bg-rose-100 text-rose-700',
    tab_visible: 'bg-emerald-100 text-emerald-700',
    fullscreen_exit: 'bg-amber-100 text-amber-700',
};

const submissionReasonLabels = {
    manual: 'Sinh viên chủ động nộp bài',
    tab_hidden: 'Tự động nộp do rời tab thi',
    time_expired: 'Tự động nộp do hết giờ',
};

const submissionReasonClasses = {
    manual: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    tab_hidden: 'border-rose-200 bg-rose-50 text-rose-800',
    time_expired: 'border-orange-200 bg-orange-50 text-orange-800',
};

const getEventCount = (attempt, eventType) => {
    return (attempt.events ?? []).filter(
        (event) => event.event_type === eventType
    ).length;
};

// Có ít nhất một lần sinh viên rời khỏi trang thi.
const hasLeftExamTab = (attempt) => {
    return getEventCount(attempt, 'tab_hidden') > 0;
};

// Có ít nhất một lần sinh viên thoát toàn màn hình.
const hasExitedFullscreen = (attempt) => {
    return getEventCount(attempt, 'fullscreen_exit') > 0;
};

// Tự động nộp bài do rời tab, căn cứ vào lý do được lưu trong database.
const isAutoSubmittedByTab = (attempt) => {
    return attempt.submission_reason === 'tab_hidden';
};

// Tự động nộp bài do hết giờ.
const isAutoSubmittedByTime = (attempt) => {
    return attempt.submission_reason === 'time_expired';
};

// Tất cả trường hợp tự động nộp bài.
const isAutoSubmitted = (attempt) => {
    return attempt.auto_submitted === true ||
        isAutoSubmittedByTab(attempt) ||
        isAutoSubmittedByTime(attempt);
};

// Có sự kiện cần giảng viên xem xét.
const hasWarning = (attempt) => {
    return hasLeftExamTab(attempt) || hasExitedFullscreen(attempt);
};

// Thống kê số lượt thi có ghi nhận sự kiện đáng chú ý.
const warningAttemptCount = computed(() => {
    return props.attempts.filter(hasWarning).length;
});

const autoSubmittedCount = computed(() => {
    return props.attempts.filter(isAutoSubmitted).length;
});

const tabHiddenTotal = computed(() => {
    return props.attempts.reduce(
        (total, attempt) => total + getEventCount(attempt, 'tab_hidden'),
        0
    );
});

const fullscreenExitTotal = computed(() => {
    return props.attempts.reduce(
        (total, attempt) => total + getEventCount(attempt, 'fullscreen_exit'),
        0
    );
});

const tabHiddenSubmissionCount = computed(() => {
    return props.summary.tab_hidden_submissions ??
        props.attempts.filter(isAutoSubmittedByTab).length;
});

const timeExpiredSubmissionCount = computed(() => {
    return props.summary.time_expired_submissions ??
        props.attempts.filter(isAutoSubmittedByTime).length;
});

const filteredAttempts = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return props.attempts.filter((attempt) => {
        const matchesSearch =
            !keyword ||
            attempt.student?.name?.toLowerCase().includes(keyword) ||
            attempt.student?.email?.toLowerCase().includes(keyword) ||
            String(attempt.id).includes(keyword);

        const matchesStatus =
            statusFilter.value === 'all' ||
            attempt.status === statusFilter.value;

        let matchesWarning = true;

        if (warningFilter.value === 'warning') {
            matchesWarning = hasWarning(attempt);
        } else if (warningFilter.value === 'auto_submitted') {
            matchesWarning = isAutoSubmitted(attempt);
        } else if (warningFilter.value === 'tab_hidden') {
            matchesWarning = isAutoSubmittedByTab(attempt);
        } else if (warningFilter.value === 'time_expired') {
            matchesWarning = isAutoSubmittedByTime(attempt);
        }

        return matchesSearch && matchesStatus && matchesWarning;
    });
});

const toggleExpanded = (attemptId) => {
    if (expandedAttempts.value.includes(attemptId)) {
        expandedAttempts.value = expandedAttempts.value.filter(
            (id) => id !== attemptId
        );
    } else {
        expandedAttempts.value.push(attemptId);
    }
};

const isExpanded = (attemptId) => {
    return expandedAttempts.value.includes(attemptId);
};

const formatDateTime = (value) => {
    if (!value) return '—';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat('vi-VN', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }).format(date);
};

const formatScore = (score) => {
    if (score === null || score === undefined || score === '') {
        return '—';
    }

    return Number(score).toFixed(2);
};

const refreshData = () => {
    refreshing.value = true;

    router.reload({
        only: ['attempts', 'summary'],
        preserveScroll: true,
        onFinish: () => {
            refreshing.value = false;
        },
    });
};

const getEventLabel = (event) => {
    const labels = {
        tab_hidden: 'Sinh viên rời khỏi trang thi',
        tab_visible: 'Sinh viên quay lại trang thi',
        fullscreen_exit: 'Sinh viên thoát toàn màn hình',
    };

    return labels[event.event_type] || event.label || 'Sự kiện khác';
};

const getLatestEvent = (attempt) => {
    return attempt.events?.[0] ?? null;
};

const getSubmissionReasonLabel = (attempt) => {
    if (attempt.submission_reason_label) {
        return attempt.submission_reason_label;
    }

    return submissionReasonLabels[attempt.submission_reason] ||
        'Không có thông tin lý do nộp bài';
};

const getSubmissionReasonClass = (attempt) => {
    return submissionReasonClasses[attempt.submission_reason] ||
        'border-slate-200 bg-slate-50 text-slate-700';
};

const getAttemptWarningText = (attempt) => {
    if (isAutoSubmittedByTab(attempt)) {
        return 'Hệ thống đã tự động nộp bài do rời tab thi.';
    }

    if (isAutoSubmittedByTime(attempt)) {
        return 'Hệ thống đã tự động nộp bài do hết thời gian.';
    }

    if (hasLeftExamTab(attempt)) {
        return 'Có ghi nhận sinh viên rời khỏi trang thi.';
    }

    if (hasExitedFullscreen(attempt)) {
        return 'Có ghi nhận sinh viên thoát toàn màn hình.';
    }

    return '';
};
</script>

<template>
    <Head title="Theo dõi thi" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 text-sm text-gray-500">
                        <Link
                            :href="route('teacher.exams.index')"
                            class="transition hover:text-indigo-600"
                        >
                            Danh sách đề thi
                        </Link>

                        <span>/</span>

                        <span class="font-medium text-indigo-600">
                            Theo dõi thi
                        </span>
                    </div>

                    <h2 class="mt-2 text-xl font-bold text-gray-800 sm:text-2xl">
                        Giám sát quá trình thi
                    </h2>
                </div>

                <button
                    type="button"
                    @click="refreshData"
                    :disabled="refreshing"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg
                        class="h-4 w-4"
                        :class="{ 'animate-spin': refreshing }"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M20 7v5h-5M4 17v-5h5M5.5 9a7 7 0 0112.2-2L20 12M4 12l2.3 5a7 7 0 0012.2-2"
                        />
                    </svg>

                    {{ refreshing ? 'Đang cập nhật...' : 'Làm mới dữ liệu' }}
                </button>
            </div>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-indigo-50/70 via-white to-sky-50/70 py-6">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Thông tin đề thi -->
                <div class="overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-600 via-violet-600 to-purple-600 p-6 text-white shadow-lg sm:p-8">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="mb-3 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">
                                <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                                THÔNG TIN ĐỀ THI
                            </div>

                            <h1 class="text-2xl font-bold sm:text-3xl">
                                {{ exam.title }}
                            </h1>

                            <p class="mt-2 text-sm text-indigo-100">
                                Môn học: {{ exam.subject || 'Chưa xác định' }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-white/20 bg-white/10 p-4 sm:min-w-44">
                            <p class="text-sm text-indigo-100">
                                Tổng lượt thi
                            </p>

                            <p class="mt-1 text-3xl font-bold">
                                {{ summary.total }}
                            </p>

                            <p class="mt-1 text-xs text-indigo-100">
                                Lượt thi được ghi nhận
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Thống kê trạng thái -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-blue-100 bg-blue-50 p-5 shadow-sm">
                        <p class="text-sm font-medium text-blue-700">
                            Đang làm bài
                        </p>
                        <p class="mt-2 text-3xl font-bold text-blue-800">
                            {{ summary.in_progress }}
                        </p>
                        <p class="mt-1 text-xs text-blue-600">
                            Lượt thi chưa kết thúc
                        </p>
                    </div>

                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5 shadow-sm">
                        <p class="text-sm font-medium text-emerald-700">
                            Đã nộp bài
                        </p>
                        <p class="mt-2 text-3xl font-bold text-emerald-800">
                            {{ summary.submitted }}
                        </p>
                        <p class="mt-1 text-xs text-emerald-600">
                            Lượt thi đã hoàn thành
                        </p>
                    </div>

                    <div class="rounded-2xl border border-rose-100 bg-rose-50 p-5 shadow-sm">
                        <p class="text-sm font-medium text-rose-700">
                            Hết thời gian
                        </p>
                        <p class="mt-2 text-3xl font-bold text-rose-800">
                            {{ summary.expired }}
                        </p>
                        <p class="mt-1 text-xs text-rose-600">
                            Lượt thi hết thời lượng
                        </p>
                    </div>

                    <div class="rounded-2xl border border-amber-100 bg-amber-50 p-5 shadow-sm">
                        <p class="text-sm font-medium text-amber-700">
                            Tổng sự kiện
                        </p>
                        <p class="mt-2 text-3xl font-bold text-amber-800">
                            {{ summary.events }}
                        </p>
                        <p class="mt-1 text-xs text-amber-600">
                            Sự kiện được hệ thống ghi nhận
                        </p>
                    </div>
                </div>

                <!-- Thống kê tự động nộp bài -->
                <div class="rounded-3xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-6">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800">
                            Thống kê lý do nộp bài
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Phân biệt lượt thi chủ động nộp và lượt thi được hệ thống tự động kết thúc.
                        </p>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5">
                            <p class="text-sm font-medium text-indigo-700">
                                Tổng lượt tự động nộp
                            </p>
                            <p class="mt-2 text-3xl font-bold text-indigo-800">
                                {{ summary.auto_submitted ?? autoSubmittedCount }}
                            </p>
                            <p class="mt-1 text-xs text-indigo-600">
                                Bao gồm rời tab và hết giờ
                            </p>
                        </div>

                        <div class="rounded-2xl border border-rose-100 bg-rose-50 p-5">
                            <p class="text-sm font-medium text-rose-700">
                                Tự động nộp do rời tab
                            </p>
                            <p class="mt-2 text-3xl font-bold text-rose-800">
                                {{ tabHiddenSubmissionCount }}
                            </p>
                            <p class="mt-1 text-xs text-rose-600">
                                Lý do được lưu khi kết thúc lượt thi
                            </p>
                        </div>

                        <div class="rounded-2xl border border-orange-100 bg-orange-50 p-5">
                            <p class="text-sm font-medium text-orange-700">
                                Tự động nộp do hết giờ
                            </p>
                            <p class="mt-2 text-3xl font-bold text-orange-800">
                                {{ timeExpiredSubmissionCount }}
                            </p>
                            <p class="mt-1 text-xs text-orange-600">
                                Hết thời lượng làm bài
                            </p>
                        </div>

                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
                            <p class="text-sm font-medium text-emerald-700">
                                Có sự kiện cần xem xét
                            </p>
                            <p class="mt-2 text-3xl font-bold text-emerald-800">
                                {{ warningAttemptCount }}
                            </p>
                            <p class="mt-1 text-xs text-emerald-600">
                                {{ tabHiddenTotal }} lần rời tab · {{ fullscreenExitTotal }} lần thoát toàn màn hình
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Danh sách lượt thi -->
                <div class="overflow-hidden rounded-3xl border border-indigo-100 bg-white shadow-sm">
                    <div class="border-b border-gray-100 p-5 sm:p-6">
                        <div class="flex flex-col gap-4">
                            <div>
                                <h3 class="text-lg font-bold text-gray-800">
                                    Danh sách sinh viên dự thi
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    Theo dõi trạng thái, kết quả, lý do nộp bài và sự kiện của từng lượt thi.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <input
                                    v-model="search"
                                    type="text"
                                    placeholder="Tìm tên, email hoặc mã lượt thi..."
                                    class="rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-400 focus:ring-indigo-400 sm:col-span-1"
                                />

                                <select
                                    v-model="statusFilter"
                                    class="rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-400 focus:ring-indigo-400"
                                >
                                    <option value="all">Tất cả trạng thái</option>
                                    <option value="in_progress">Đang làm bài</option>
                                    <option value="submitted">Đã nộp bài</option>
                                    <option value="expired">Hết thời gian</option>
                                </select>

                                <select
                                    v-model="warningFilter"
                                    class="rounded-xl border-gray-200 text-sm shadow-sm focus:border-indigo-400 focus:ring-indigo-400"
                                >
                                    <option value="all">Tất cả lượt thi</option>
                                    <option value="warning">Có sự kiện cần xem xét</option>
                                    <option value="auto_submitted">Tất cả lượt tự động nộp</option>
                                    <option value="tab_hidden">Tự động nộp do rời tab</option>
                                    <option value="time_expired">Tự động nộp do hết giờ</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Không có lượt thi -->
                    <div
                        v-if="filteredAttempts.length === 0"
                        class="px-6 py-16 text-center"
                    >
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-indigo-50 text-3xl">
                            📋
                        </div>

                        <h4 class="mt-4 font-semibold text-gray-800">
                            {{ attempts.length === 0
                                ? 'Chưa có sinh viên tham gia thi'
                                : 'Không tìm thấy kết quả phù hợp'
                            }}
                        </h4>

                        <p class="mt-2 text-sm text-gray-500">
                            {{
                                attempts.length === 0
                                    ? 'Danh sách lượt thi sẽ xuất hiện khi sinh viên bắt đầu làm bài.'
                                    : 'Thử thay đổi từ khóa hoặc bộ lọc.'
                            }}
                        </p>
                    </div>

                    <!-- Danh sách -->
                    <div v-else class="divide-y divide-gray-100">
                        <div
                            v-for="attempt in filteredAttempts"
                            :key="attempt.id"
                            class="p-5 transition hover:bg-indigo-50/30 sm:p-6"
                        >
                            <div class="flex flex-col gap-4">
                                <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                                    <!-- Sinh viên -->
                                    <div class="flex min-w-0 items-start gap-3">
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-100 to-purple-100 text-lg font-bold text-indigo-700">
                                            {{
                                                attempt.student?.name
                                                    ?.trim()
                                                    ?.charAt(0)
                                                    ?.toUpperCase() || '?'
                                            }}
                                        </div>

                                        <div class="min-w-0">
                                            <h4 class="truncate font-bold text-gray-800">
                                                {{ attempt.student?.name || 'Không xác định' }}
                                            </h4>

                                            <p class="mt-1 truncate text-sm text-gray-500">
                                                {{ attempt.student?.email || 'Không có email' }}
                                            </p>

                                            <p class="mt-1 text-xs text-gray-400">
                                                Lượt thi #{{ attempt.id }}
                                                <span class="mx-1">•</span>
                                                Mã đề {{ attempt.variant_code }}
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Thông tin lượt thi -->
                                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 xl:min-w-[560px]">
                                        <div>
                                            <p class="text-xs text-gray-400">
                                                Trạng thái
                                            </p>

                                            <span
                                                class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                                :class="statusClasses[attempt.status] || 'bg-gray-100 text-gray-600'"
                                            >
                                                {{ statusLabels[attempt.status] || attempt.status }}
                                            </span>
                                        </div>

                                        <div>
                                            <p class="text-xs text-gray-400">
                                                Câu đã trả lời
                                            </p>

                                            <p class="mt-1 font-semibold text-gray-800">
                                                {{ attempt.answered_count }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-gray-400">
                                                Điểm số
                                            </p>

                                            <p class="mt-1 font-semibold text-indigo-700">
                                                {{ formatScore(attempt.score) }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-gray-400">
                                                Sự kiện
                                            </p>

                                            <p
                                                class="mt-1 font-semibold"
                                                :class="hasWarning(attempt) ? 'text-rose-600' : 'text-emerald-600'"
                                            >
                                                {{ attempt.event_count }}
                                            </p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        @click="toggleExpanded(attempt.id)"
                                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100"
                                    >
                                        {{ isExpanded(attempt.id) ? 'Thu gọn' : 'Chi tiết sự kiện' }}

                                        <svg
                                            class="h-4 w-4 transition-transform"
                                            :class="{ 'rotate-180': isExpanded(attempt.id) }"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="m6 9 6 6 6-6"
                                            />
                                        </svg>
                                    </button>
                                </div>

                                <!-- Lý do nộp bài -->
                                <div
                                    v-if="attempt.submitted_at"
                                    class="rounded-xl border p-3"
                                    :class="getSubmissionReasonClass(attempt)"
                                >
                                    <div class="flex items-start gap-3">
                                        <span class="text-lg">
                                            {{
                                                attempt.submission_reason === 'tab_hidden'
                                                    ? '⚠️'
                                                    : attempt.submission_reason === 'time_expired'
                                                        ? '⏰'
                                                        : attempt.submission_reason === 'manual'
                                                            ? '✓'
                                                            : 'ℹ️'
                                            }}
                                        </span>

                                        <div class="min-w-0">
                                            <p class="text-sm font-bold">
                                                {{ getSubmissionReasonLabel(attempt) }}
                                            </p>

                                            <p class="mt-1 text-xs leading-5 opacity-90">
                                                {{
                                                    attempt.submission_reason === 'tab_hidden'
                                                        ? 'Hệ thống ghi nhận sự kiện chuyển khỏi tab thi và tự động kết thúc lượt thi.'
                                                        : attempt.submission_reason === 'time_expired'
                                                            ? 'Thời gian làm bài kết thúc và hệ thống tự động nộp bài.'
                                                            : attempt.submission_reason === 'manual'
                                                                ? 'Sinh viên đã chủ động hoàn thành và nộp bài.'
                                                                : 'Lượt thi này chưa có dữ liệu về lý do nộp bài.'
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Sự kiện cần chú ý -->
                                <div
                                    v-if="hasWarning(attempt)"
                                    class="rounded-xl border border-amber-200 bg-amber-50 p-3"
                                >
                                    <div class="flex items-start gap-3">
                                        <span class="text-xl">⚠️</span>

                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-amber-800">
                                                {{ getAttemptWarningText(attempt) }}
                                            </p>

                                            <p class="mt-1 text-xs leading-5 text-amber-700">
                                                Rời tab: {{ getEventCount(attempt, 'tab_hidden') }} lần
                                                <span class="mx-1">•</span>
                                                Thoát toàn màn hình: {{ getEventCount(attempt, 'fullscreen_exit') }} lần
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    v-else-if="!isAutoSubmittedByTime(attempt)"
                                    class="rounded-xl border border-emerald-100 bg-emerald-50/60 px-3 py-2"
                                >
                                    <p class="text-xs font-medium text-emerald-700">
                                        ✓ Chưa ghi nhận sự kiện rời tab hoặc thoát toàn màn hình.
                                    </p>
                                </div>
                            </div>

                            <!-- Thời gian -->
                            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-xs text-gray-500">
                                <p>
                                    <span class="font-medium text-gray-600">
                                        Bắt đầu:
                                    </span>
                                    {{ formatDateTime(attempt.started_at) }}
                                </p>

                                <p>
                                    <span class="font-medium text-gray-600">
                                        Nộp bài:
                                    </span>
                                    {{ formatDateTime(attempt.submitted_at) }}
                                </p>

                                <p v-if="getLatestEvent(attempt)">
                                    <span class="font-medium text-gray-600">
                                        Sự kiện gần nhất:
                                    </span>
                                    {{ formatDateTime(getLatestEvent(attempt).occurred_at) }}
                                </p>
                            </div>

                            <!-- Chi tiết sự kiện -->
                            <div
                                v-if="isExpanded(attempt.id)"
                                class="mt-5 rounded-2xl border border-indigo-100 bg-indigo-50/50 p-4 sm:p-5"
                            >
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <h5 class="font-bold text-gray-800">
                                        Lịch sử sự kiện
                                    </h5>

                                    <span class="text-xs text-gray-500">
                                        {{ attempt.event_count }} sự kiện được ghi nhận
                                    </span>
                                </div>

                                <div
                                    v-if="attempt.events?.length"
                                    class="mt-4 space-y-3"
                                >
                                    <div
                                        v-for="event in attempt.events"
                                        :key="event.id"
                                        class="flex items-start gap-3 rounded-xl border border-gray-100 bg-white p-3"
                                    >
                                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gray-50 text-lg">
                                            {{
                                                event.event_type === 'tab_hidden'
                                                    ? '🚨'
                                                    : event.event_type === 'tab_visible'
                                                        ? '↩️'
                                                        : event.event_type === 'fullscreen_exit'
                                                            ? '⛶'
                                                            : 'ℹ️'
                                            }}
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span
                                                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                                    :class="eventClasses[event.event_type] || 'bg-gray-100 text-gray-600'"
                                                >
                                                    {{ getEventLabel(event) }}
                                                </span>
                                            </div>

                                            <p class="mt-1.5 text-xs text-gray-500">
                                                {{ formatDateTime(event.occurred_at) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    v-else
                                    class="mt-4 rounded-xl bg-white p-6 text-center"
                                >
                                    <p class="text-sm text-gray-500">
                                        Chưa ghi nhận sự kiện nào trong lượt thi này.
                                    </p>
                                </div>

                                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3">
                                    <p class="text-xs leading-5 text-amber-800">
                                        <strong>Lưu ý:</strong>
                                        Hệ thống ghi nhận việc rời tab và thoát toàn màn hình để giảng viên xem xét.
                                        Đây là dấu hiệu cần chú ý, không tự động chứng minh sinh viên gian lận.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tổng kết danh sách -->
                    <div
                        v-if="filteredAttempts.length > 0"
                        class="border-t border-gray-100 bg-gray-50 px-5 py-4 text-sm text-gray-500"
                    >
                        Đang hiển thị
                        <strong class="text-gray-800">
                            {{ filteredAttempts.length }}
                        </strong>
                        / {{ attempts.length }} lượt thi
                    </div>
                </div>

                <!-- Ghi chú -->
                <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
                    <div class="flex items-start gap-3">
                        <span class="text-xl">💡</span>

                        <div>
                            <h4 class="text-sm font-bold text-sky-800">
                                Thông tin về chức năng giám sát
                            </h4>

                            <p class="mt-1 text-sm leading-6 text-sky-700">
                                Hệ thống lưu lý do kết thúc lượt thi gồm sinh viên chủ động nộp,
                                tự động nộp do rời tab và tự động nộp do hết giờ.
                                Giảng viên có thể xem lý do, thời điểm nộp bài và lịch sử sự kiện
                                của từng sinh viên.
                            </p>

                            <p class="mt-1 text-xs text-sky-600">
                                Dữ liệu được cập nhật khi giảng viên nhấn nút Làm mới dữ liệu.
                                Sự kiện rời tab hoặc thoát toàn màn hình là dữ liệu tham khảo,
                                không tự động chứng minh hành vi gian lận.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
