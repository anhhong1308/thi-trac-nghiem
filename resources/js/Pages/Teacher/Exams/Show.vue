
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    exam: {
        type: Object,
        required: true,
    },
});

const isMatrixExam = (exam) => {
    return (exam.variants || []).length > 0;
};

const getQuestionCount = (exam) => {
    if (isMatrixExam(exam)) {
        return exam.variants?.[0]?.variant_questions?.length || 0;
    }

    return exam.exam_questions?.length || 0;
};

const hasQuestions = (exam) => {
    if (isMatrixExam(exam)) {
        return exam.variants.some(
            (variant) => (variant.variant_questions || []).length > 0
        );
    }

    return (exam.exam_questions || []).length > 0;
};

const getOptions = (item) => {
    // Đề ma trận: sử dụng thứ tự đáp án đã lưu riêng cho từng mã đề.
    if (item.option_orders?.length) {
        return item.option_orders
            .map((order) => order.question_option)
            .filter(Boolean);
    }

    // Đề thủ công: sử dụng thứ tự đáp án gốc.
    return item.question?.options || [];
};

const formatQuestionScore = (score) => {
    return Number(score || 0).toLocaleString('vi-VN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 6,
    });
};

const updateExamStatus = (exam) => {
    let newStatus;
    let confirmMessage;

    if (exam.status === 'draft') {
        newStatus = 'published';
        confirmMessage =
            'Bạn có chắc chắn muốn xuất bản đề thi này không? Sinh viên sẽ có thể nhìn thấy đề thi.';
    } else if (exam.status === 'published') {
        newStatus = 'closed';
        confirmMessage =
            'Bạn có chắc chắn muốn đóng đề thi này không? Sinh viên sẽ không thể tiếp tục bắt đầu làm bài.';
    } else if (exam.status === 'closed') {
        newStatus = 'published';
        confirmMessage =
            'Bạn có chắc chắn muốn mở lại đề thi này không?';
    } else {
        return;
    }

    if (!confirm(confirmMessage)) {
        return;
    }

    router.patch(
        route('teacher.exams.status', exam.id),
        {
            status: newStatus,
        },
        {
            preserveScroll: true,
        }
    );
};
</script>

<template>
    <Head :title="`Chi tiết đề thi - ${exam.title}`" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">

                <!-- Header -->
                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-violet-600">
                            QUẢN LÝ ĐỀ THI
                        </p>

                        <h1 class="mt-1 text-3xl font-bold text-slate-800">
                            Chi tiết đề thi
                        </h1>

                        <p class="mt-2 text-sm text-slate-500">
                            Xem thông tin, quản lý trạng thái và danh sách câu hỏi trong đề thi.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <!-- Theo dõi thi -->
                        <Link
                            :href="route('teacher.exams.monitoring', exam.id)"
                            class="rounded-xl bg-teal-100 px-5 py-3 text-sm font-semibold text-teal-700 shadow-sm transition hover:bg-teal-200"
                        >
                            👁️ Theo dõi thi
                        </Link>

                        <Link
                            v-if="!isMatrixExam(exam) && ['draft', 'closed'].includes(exam.status)"
                            :href="route('teacher.exams.edit', exam.id)"
                            class="rounded-xl bg-violet-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700"
                        >
                            Chỉnh sửa
                        </Link>

                        <button
                            v-if="exam.status === 'draft'"
                            type="button"
                            @click="updateExamStatus(exam)"
                            :disabled="!hasQuestions(exam)"
                            class="rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:from-emerald-600 hover:to-teal-600 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            🚀 Xuất bản đề thi
                        </button>

                        <button
                            v-if="exam.status === 'published'"
                            type="button"
                            @click="updateExamStatus(exam)"
                            class="rounded-xl bg-gradient-to-r from-rose-500 to-orange-500 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:from-rose-600 hover:to-orange-600"
                        >
                            🔒 Đóng đề thi
                        </button>

                        <button
                            v-if="exam.status === 'closed'"
                            type="button"
                            @click="updateExamStatus(exam)"
                            class="rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:from-emerald-600 hover:to-teal-600"
                        >
                            🔓 Mở lại đề thi
                        </button>

                        <Link
                            :href="route('teacher.exams.index')"
                            class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Quay lại
                        </Link>
                    </div>
                </div>

                <!-- Exam information -->
                <div class="mb-6 rounded-2xl border border-sky-100 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-2xl font-bold text-slate-800">
                                {{ exam.title }}
                            </h2>

                            <p class="mt-2 text-slate-500">
                                {{ exam.subject?.name || 'Chưa có môn học' }}

                                <span v-if="exam.subject?.code">
                                    ({{ exam.subject.code }})
                                </span>
                            </p>

                            <span
                                v-if="isMatrixExam(exam)"
                                class="mt-3 inline-flex rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-700"
                            >
                                Đề thi tạo theo ma trận
                            </span>

                            <span
                                v-else
                                class="mt-3 inline-flex rounded-full bg-sky-100 px-3 py-1 text-xs font-bold text-sky-700"
                            >
                                Đề thi thủ công
                            </span>
                        </div>

                        <span
                            class="rounded-full px-4 py-2 text-sm font-semibold"
                            :class="{
                                'bg-amber-100 text-amber-700': exam.status === 'draft',
                                'bg-emerald-100 text-emerald-700': exam.status === 'published',
                                'bg-slate-100 text-slate-600': exam.status === 'closed',
                            }"
                        >
                            {{
                                exam.status === 'draft'
                                    ? 'Bản nháp'
                                    : exam.status === 'published'
                                        ? 'Đã xuất bản'
                                        : exam.status === 'closed'
                                            ? 'Đã đóng'
                                            : exam.status
                            }}
                        </span>
                    </div>

                    <p
                        v-if="exam.description"
                        class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-600"
                    >
                        {{ exam.description }}
                    </p>

                    <div class="mt-6 grid gap-4 sm:grid-cols-4">
                        <div class="rounded-xl bg-sky-50 p-4">
                            <p class="text-sm text-sky-600">
                                Thời gian làm bài
                            </p>

                            <p class="mt-1 text-2xl font-bold text-sky-800">
                                {{ exam.duration_minutes }} phút
                            </p>
                        </div>

                        <div class="rounded-xl bg-violet-50 p-4">
                            <p class="text-sm text-violet-600">
                                Số câu mỗi mã đề
                            </p>

                            <p class="mt-1 text-2xl font-bold text-violet-800">
                                {{ getQuestionCount(exam) }}
                            </p>
                        </div>

                        <div class="rounded-xl bg-pink-50 p-4">
                            <p class="text-sm text-pink-600">
                                Số mã đề
                            </p>

                            <p class="mt-1 text-2xl font-bold text-pink-800">
                                {{ isMatrixExam(exam) ? exam.variants.length : 1 }}
                            </p>
                        </div>

                        <div class="rounded-xl bg-emerald-50 p-4">
                            <p class="text-sm text-emerald-600">
                                Tổng điểm tối đa
                            </p>

                            <p class="mt-1 text-2xl font-bold text-emerald-800">
                                {{ Number(exam.total_score || 10).toLocaleString('vi-VN', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                }) }} / 10
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 rounded-xl border border-violet-100 bg-violet-50 p-4">
                        <p class="text-sm leading-6 text-violet-800">
                            <strong>Cách tính điểm:</strong>
                            Tổng điểm đề thi là 10 điểm. Điểm được phân bổ cho
                            từng câu hỏi theo số lượng câu trong mỗi mã đề.
                        </p>
                    </div>

                    <div
                        v-if="isMatrixExam(exam)"
                        class="mt-4 rounded-xl border border-sky-200 bg-sky-50 p-4"
                    >
                        <p class="text-sm leading-6 text-sky-800">
                            <strong>Đề thi ma trận:</strong>
                            Hệ thống tạo nhiều mã đề với thứ tự câu hỏi và đáp án
                            được xáo trộn độc lập. Sinh viên sẽ được phân công một
                            mã đề khi bắt đầu làm bài.
                        </p>
                    </div>

                    <div
                        v-if="exam.status === 'draft'"
                        class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4"
                    >
                        <p class="text-sm leading-6 text-amber-800">
                            <strong>Đề thi đang ở trạng thái bản nháp.</strong>
                            Sinh viên chưa thể nhìn thấy đề thi. Hãy kiểm tra nội dung
                            trước khi xuất bản.
                        </p>
                    </div>

                    <div
                        v-else-if="exam.status === 'published'"
                        class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4"
                    >
                        <p class="text-sm leading-6 text-emerald-800">
                            <strong>Đề thi đã được xuất bản.</strong>
                            Đề thi đã sẵn sàng cho sinh viên truy cập.
                        </p>
                    </div>

                    <div
                        v-else-if="exam.status === 'closed'"
                        class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4"
                    >
                        <p class="text-sm leading-6 text-slate-700">
                            <strong>Đề thi đã đóng.</strong>
                            Sinh viên không thể bắt đầu làm bài mới cho đến khi
                            giảng viên mở lại đề thi.
                        </p>
                    </div>
                </div>

                <!-- Matrix exam questions -->
                <template v-if="isMatrixExam(exam)">
                    <div class="mb-5">
                        <h2 class="text-xl font-bold text-slate-800">
                            Danh sách mã đề
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Kiểm tra câu hỏi và thứ tự đáp án của từng mã đề.
                        </p>
                    </div>

                    <div
                        v-for="variant in exam.variants"
                        :key="variant.id"
                        class="mb-6 overflow-hidden rounded-2xl border border-violet-100 bg-white shadow-sm"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-violet-100 bg-gradient-to-r from-violet-50 to-sky-50 px-6 py-5">
                            <div>
                                <h3 class="text-xl font-bold text-violet-800">
                                    Mã đề {{ variant.code }}
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    {{ variant.variant_questions?.length || 0 }} câu hỏi
                                </p>
                            </div>

                            <span class="rounded-xl bg-white px-4 py-2 text-sm font-bold text-violet-700 shadow-sm">
                                Tổng điểm: 10,00
                            </span>
                        </div>

                        <div class="space-y-5 p-6">
                            <div
                                v-if="!variant.variant_questions?.length"
                                class="rounded-xl bg-slate-50 p-8 text-center text-slate-500"
                            >
                                Mã đề này chưa có câu hỏi.
                            </div>

                            <div
                                v-for="(item, index) in variant.variant_questions"
                                :key="item.id"
                                class="rounded-xl border border-slate-200 p-5"
                            >
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <span class="rounded-lg bg-sky-100 px-3 py-1 text-sm font-bold text-sky-700">
                                        Câu {{ index + 1 }}
                                    </span>

                                    <span class="rounded-lg bg-violet-50 px-3 py-2 text-sm font-bold text-violet-700">
                                        {{ formatQuestionScore(item.score) }} điểm
                                    </span>
                                </div>

                                <p class="font-medium leading-7 text-slate-800">
                                    {{ item.question?.content || 'Nội dung câu hỏi không tồn tại.' }}
                                </p>

                                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                                    <span
                                        v-if="item.question?.chapter"
                                        class="rounded-full bg-orange-50 px-3 py-1 text-orange-700"
                                    >
                                        {{ item.question.chapter.name }}
                                    </span>

                                    <span
                                        v-if="item.question?.bloom_level"
                                        class="rounded-full bg-violet-50 px-3 py-1 text-violet-700"
                                    >
                                        {{ item.question.bloom_level.name }}
                                    </span>
                                </div>

                                <div
                                    v-if="getOptions(item).length"
                                    class="mt-4 grid gap-3 sm:grid-cols-2"
                                >
                                    <div
                                        v-for="(option, optionIndex) in getOptions(item)"
                                        :key="option.id"
                                        class="flex items-start gap-3 rounded-lg border p-3"
                                        :class="option.is_correct
                                            ? 'border-emerald-200 bg-emerald-50'
                                            : 'border-slate-100 bg-slate-50'"
                                    >
                                        <span
                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                            :class="option.is_correct
                                                ? 'bg-emerald-200 text-emerald-800'
                                                : 'bg-slate-200 text-slate-600'"
                                        >
                                            {{ String.fromCharCode(65 + optionIndex) }}
                                        </span>

                                        <span class="text-sm leading-6 text-slate-700">
                                            {{ option.content }}
                                        </span>

                                        <span
                                            v-if="option.is_correct"
                                            class="ml-auto text-xs font-bold text-emerald-700"
                                        >
                                            Đúng
                                        </span>
                                    </div>
                                </div>

                                <p
                                    v-if="item.question?.explanation"
                                    class="mt-4 rounded-lg bg-amber-50 p-3 text-sm leading-6 text-amber-800"
                                >
                                    <strong>Giải thích:</strong>
                                    {{ item.question.explanation }}
                                </p>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Manual exam questions -->
                <div
                    v-else
                    class="rounded-2xl border border-violet-100 bg-white p-6 shadow-sm"
                >
                    <div class="mb-6">
                        <h2 class="text-xl font-bold text-slate-800">
                            Danh sách câu hỏi
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Nội dung, đáp án và điểm số của từng câu hỏi.
                        </p>
                    </div>

                    <div
                        v-if="!exam.exam_questions?.length"
                        class="rounded-xl bg-slate-50 p-8 text-center text-slate-500"
                    >
                        Đề thi chưa có câu hỏi.
                    </div>

                    <div v-else class="space-y-5">
                        <div
                            v-for="(item, index) in exam.exam_questions"
                            :key="item.id"
                            class="rounded-xl border border-slate-200 p-5"
                        >
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <span class="rounded-lg bg-sky-100 px-3 py-1 text-sm font-bold text-sky-700">
                                    Câu {{ index + 1 }}
                                </span>

                                <span class="rounded-lg bg-violet-50 px-3 py-2 text-sm font-bold text-violet-700">
                                    {{ formatQuestionScore(item.score) }} điểm
                                </span>
                            </div>

                            <p class="font-medium leading-7 text-slate-800">
                                {{ item.question?.content || 'Nội dung câu hỏi không tồn tại.' }}
                            </p>

                            <div class="mt-2 flex flex-wrap gap-2 text-xs">
                                <span
                                    v-if="item.question?.chapter"
                                    class="rounded-full bg-orange-50 px-3 py-1 text-orange-700"
                                >
                                    {{ item.question.chapter.name }}
                                </span>

                                <span
                                    v-if="item.question?.bloom_level"
                                    class="rounded-full bg-violet-50 px-3 py-1 text-violet-700"
                                >
                                    {{ item.question.bloom_level.name }}
                                </span>
                            </div>

                            <div
                                v-if="getOptions(item).length"
                                class="mt-4 grid gap-3 sm:grid-cols-2"
                            >
                                <div
                                    v-for="(option, optionIndex) in getOptions(item)"
                                    :key="option.id"
                                    class="flex items-start gap-3 rounded-lg border p-3"
                                    :class="option.is_correct
                                        ? 'border-emerald-200 bg-emerald-50'
                                        : 'border-slate-100 bg-slate-50'"
                                >
                                    <span
                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                        :class="option.is_correct
                                            ? 'bg-emerald-200 text-emerald-800'
                                            : 'bg-slate-200 text-slate-600'"
                                    >
                                        {{ String.fromCharCode(65 + optionIndex) }}
                                    </span>

                                    <span class="text-sm leading-6 text-slate-700">
                                        {{ option.content }}
                                    </span>

                                    <span
                                        v-if="option.is_correct"
                                        class="ml-auto text-xs font-bold text-emerald-700"
                                    >
                                        Đúng
                                    </span>
                                </div>
                            </div>

                            <p
                                v-if="item.question?.explanation"
                                class="mt-4 rounded-lg bg-amber-50 p-3 text-sm leading-6 text-amber-800"
                            >
                                <strong>Giải thích:</strong>
                                {{ item.question.explanation }}
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
