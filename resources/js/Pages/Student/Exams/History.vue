
<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
    attempts: {
        type: Object,
        required: true,
    },
});

const formatDate = (date) => {
    if (!date) return 'Không có dữ liệu';

    return new Date(date).toLocaleString('vi-VN', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatScore = (score) => {
    return Number(score ?? 0).toFixed(2);
};
</script>

<template>
    <Head title="Lịch sử thi" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <!-- Header -->
                <div class="mb-8 rounded-3xl bg-gradient-to-r from-sky-500 via-blue-500 to-violet-500 p-8 text-white shadow-lg">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="mb-2 text-sm font-medium text-sky-100">
                                EDUExam · SINH VIÊN
                            </p>

                            <h1 class="text-3xl font-extrabold">
                                Lịch sử thi của tôi
                            </h1>

                            <p class="mt-2 text-sm text-blue-100">
                                Theo dõi điểm số và xem lại kết quả những lần thi trước đây.
                            </p>
                        </div>

                        <div class="text-5xl">📚</div>
                    </div>
                </div>

                <!-- Back and count -->
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">
                            Các lần thi đã hoàn thành
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Tổng cộng {{ attempts.total }} lượt thi
                        </p>
                    </div>

                    <Link
                        :href="route('student.exams.index')"
                        class="rounded-xl bg-sky-100 px-5 py-3 text-sm font-semibold text-sky-700 transition hover:bg-sky-200"
                    >
                        ← Danh sách đề thi
                    </Link>
                </div>

                <!-- Empty state -->
                <div
                    v-if="attempts.data.length === 0"
                    class="rounded-3xl border border-dashed border-sky-200 bg-white px-6 py-16 text-center shadow-sm"
                >
                    <div class="mb-4 text-6xl">📝</div>

                    <h3 class="text-xl font-bold text-slate-800">
                        Chưa có lịch sử thi
                    </h3>

                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                        Những bài thi sau khi nộp hoặc hết thời gian sẽ được lưu tại đây.
                    </p>

                    <Link
                        :href="route('student.exams.index')"
                        class="mt-6 inline-flex rounded-xl bg-sky-500 px-6 py-3 font-semibold text-white shadow transition hover:bg-sky-600"
                    >
                        Khám phá đề thi
                    </Link>
                </div>

                <!-- History list -->
                <div v-else class="space-y-5">
                    <div
                        v-for="attempt in attempts.data"
                        :key="attempt.id"
                        class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg"
                    >
                        <div class="p-6">
                            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">

                                <!-- Exam information -->
                                <div class="min-w-0 flex-1">
                                    <div class="mb-3 flex flex-wrap items-center gap-2">
                                        <span
                                            class="rounded-full px-3 py-1 text-xs font-bold"
                                            :class="attempt.status === 'submitted'
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : 'bg-orange-100 text-orange-700'"
                                        >
                                            {{ attempt.status === 'submitted' ? 'Đã nộp bài' : 'Hết giờ' }}
                                        </span>

                                        <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-semibold text-violet-700">
                                            Lượt thi #{{ attempt.id }}
                                        </span>
                                    </div>

                                    <h3 class="text-xl font-bold text-slate-800">
                                        {{ attempt.exam.title }}
                                    </h3>

                                    <p class="mt-2 text-sm text-slate-500">
                                        📖 {{ attempt.exam.subject?.name ?? 'Chưa xác định môn học' }}
                                    </p>

                                    <p class="mt-1 text-sm text-slate-500">
                                        👨‍🏫 {{ attempt.exam.creator?.name ?? 'Chưa xác định giảng viên' }}
                                    </p>

                                    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-xs text-slate-500">
                                        <span>
                                            🕒 Bắt đầu: {{ formatDate(attempt.started_at) }}
                                        </span>

                                        <span>
                                            📅 Nộp bài: {{ formatDate(attempt.submitted_at) }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Score -->
                                <div class="rounded-2xl bg-gradient-to-br from-sky-50 to-violet-50 p-5 text-center lg:min-w-44">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        Điểm đạt được
                                    </p>

                                    <p class="my-2 text-4xl font-extrabold text-sky-600">
                                        {{ formatScore(attempt.score) }}
                                    </p>

                                    <p class="text-xs text-slate-500">
                                        / {{ formatScore(attempt.exam.total_score) }} điểm
                                    </p>
                                </div>
                            </div>

                            <!-- Statistics -->
                            <div class="mt-6 grid grid-cols-2 gap-3 border-t border-slate-100 pt-5 sm:grid-cols-4">
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <p class="text-xs text-slate-500">Tổng số câu</p>
                                    <p class="mt-1 text-xl font-bold text-slate-800">
                                        {{ attempt.statistics.total_questions }}
                                    </p>
                                </div>

                                <div class="rounded-xl bg-emerald-50 p-3">
                                    <p class="text-xs text-emerald-600">Câu đúng</p>
                                    <p class="mt-1 text-xl font-bold text-emerald-700">
                                        {{ attempt.statistics.correct_count }}
                                    </p>
                                </div>

                                <div class="rounded-xl bg-rose-50 p-3">
                                    <p class="text-xs text-rose-600">Câu sai</p>
                                    <p class="mt-1 text-xl font-bold text-rose-700">
                                        {{ attempt.statistics.incorrect_count }}
                                    </p>
                                </div>

                                <div class="rounded-xl bg-orange-50 p-3">
                                    <p class="text-xs text-orange-600">Bỏ trống</p>
                                    <p class="mt-1 text-xl font-bold text-orange-700">
                                        {{ attempt.statistics.unanswered_count }}
                                    </p>
                                </div>
                            </div>

                            <!-- Action -->
                            <div class="mt-5 flex justify-end">
                                <Link
                                    :href="route('student.attempts.result', attempt.id)"
                                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 to-violet-500 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:from-sky-600 hover:to-violet-600"
                                >
                                    Xem lại kết quả
                                    <span>→</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div
                    v-if="attempts.last_page > 1"
                    class="mt-8 flex flex-wrap items-center justify-center gap-2"
                >
                    <Link
                        v-if="attempts.prev_page_url"
                        :href="attempts.prev_page_url"
                        class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm hover:bg-sky-50"
                    >
                        ← Trước
                    </Link>

                    <span class="rounded-xl bg-sky-100 px-4 py-2 text-sm font-bold text-sky-700">
                        Trang {{ attempts.current_page }} / {{ attempts.last_page }}
                    </span>

                    <Link
                        v-if="attempts.next_page_url"
                        :href="attempts.next_page_url"
                        class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm hover:bg-sky-50"
                    >
                        Sau →
                    </Link>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
