
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    exam: {
        type: Object,
        required: true,
    },
});

const starting = ref(false);

const formatDate = (date) => {
    if (!date) return 'Chưa cập nhật';

    return new Date(date).toLocaleDateString('vi-VN');
};

const startExam = () => {
    if (starting.value) return;

    starting.value = true;

    router.post(
        route('student.exams.start', props.exam.id),
        {},
        {
            onFinish: () => {
                starting.value = false;
            },
        },
    );
};
</script>

<template>
    <Head :title="`Chi tiết đề thi - ${exam.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <p class="text-sm font-medium text-indigo-500">
                    KHÔNG GIAN HỌC TẬP
                </p>
                <h2 class="mt-1 text-2xl font-bold text-gray-800">
                    Chi tiết đề thi
                </h2>
            </div>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

                <div class="overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-500 via-violet-500 to-pink-400 p-7 text-white shadow-lg sm:p-9">
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-start">
                        <div>
                            <span class="rounded-full bg-white/20 px-4 py-1.5 text-sm font-medium">
                                ✨ EduExam dành cho sinh viên
                            </span>

                            <p class="mt-6 text-sm font-semibold uppercase tracking-wider text-white/80">
                                {{ exam.subject?.code ?? 'MÔN HỌC' }}
                            </p>

                            <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">
                                {{ exam.title }}
                            </h1>

                            <p class="mt-3 text-sm text-white/90">
                                {{ exam.subject?.name ?? 'Chưa cập nhật môn học' }}
                            </p>
                        </div>

                        <span class="w-fit rounded-full bg-emerald-400/20 px-4 py-2 text-sm font-semibold text-white">
                            ● Đã xuất bản
                        </span>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-xl">
                            📋
                        </div>

                        <div>
                            <h2 class="text-lg font-bold text-gray-800">
                                Thông tin đề thi
                            </h2>
                            <p class="text-sm text-gray-500">
                                Tổng quan về bài kiểm tra
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-2xl bg-sky-50 p-5">
                            <p class="text-sm font-medium text-sky-600">
                                Thời gian làm bài
                            </p>
                            <p class="mt-2 text-2xl font-extrabold text-sky-800">
                                {{ exam.duration_minutes }}
                                <span class="text-sm font-medium">phút</span>
                            </p>
                        </div>

                        <div class="rounded-2xl bg-violet-50 p-5">
                            <p class="text-sm font-medium text-violet-600">
                                Số câu hỏi
                            </p>
                            <p class="mt-2 text-2xl font-extrabold text-violet-800">
                                {{ exam.questions_count }}
                                <span class="text-sm font-medium">câu</span>
                            </p>
                        </div>

                        <div class="rounded-2xl bg-pink-50 p-5">
                            <p class="text-sm font-medium text-pink-600">
                                Tổng điểm
                            </p>
                            <p class="mt-2 text-2xl font-extrabold text-pink-800">
                                {{ Number(exam.total_score).toFixed(2) }}
                                <span class="text-sm font-medium">điểm</span>
                            </p>
                        </div>

                        <div class="rounded-2xl bg-emerald-50 p-5">
                            <p class="text-sm font-medium text-emerald-600">
                                Trạng thái
                            </p>
                            <p class="mt-2 text-xl font-extrabold text-emerald-800">
                                Đã xuất bản
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="text-lg font-bold text-gray-800">
                        📝 Giới thiệu đề thi
                    </h2>

                    <p class="mt-4 whitespace-pre-line text-sm leading-7 text-gray-600">
                        {{ exam.description || 'Giảng viên chưa cung cấp mô tả cho đề thi này.' }}
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="text-lg font-bold text-gray-800">
                        👨‍🏫 Thông tin giảng viên
                    </h2>

                    <div class="mt-4 flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-violet-100 text-xl">
                            👤
                        </div>

                        <div>
                            <p class="font-semibold text-gray-800">
                                {{ exam.creator?.name ?? 'Chưa cập nhật' }}
                            </p>
                            <p class="mt-1 text-sm text-gray-500">
                                Người tạo đề thi
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-gray-100 pt-4 text-sm text-gray-500">
                        Ngày tạo đề thi: {{ formatDate(exam.created_at) }}
                    </div>
                </div>

                <div class="rounded-3xl border border-amber-100 bg-amber-50 p-6">
                    <h3 class="font-bold text-amber-800">
                        ⚠️ Lưu ý trước khi làm bài
                    </h3>

                    <ul class="mt-3 list-inside list-disc space-y-2 text-sm leading-6 text-amber-800">
                        <li>Kiểm tra kỹ thời gian làm bài trước khi bắt đầu.</li>
                        <li>Đọc kỹ nội dung từng câu hỏi và lựa chọn đáp án phù hợp.</li>
                        <li>Không đóng trình duyệt hoặc đăng xuất khi đang làm bài.</li>
                        <li>Bài thi sẽ được nộp khi hết thời gian theo quy định.</li>
                    </ul>
                </div>

                <div class="flex flex-col-reverse justify-between gap-3 sm:flex-row">
                    <Link
                        :href="route('student.exams.index')"
                        class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-6 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        ← Quay lại danh sách
                    </Link>

                    <button
                        type="button"
                        @click="startExam"
                        :disabled="starting"
                        class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-8 py-3 text-sm font-bold text-white shadow-lg shadow-violet-100 transition hover:-translate-y-0.5 hover:shadow-xl disabled:cursor-wait disabled:opacity-60"
                    >
                        {{ starting ? 'Đang chuẩn bị bài thi...' : 'Bắt đầu làm bài' }}
                        <span class="ml-2">→</span>
                    </button>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
