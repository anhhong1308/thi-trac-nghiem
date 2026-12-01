
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    exams: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
            total: 0,
        }),
    },
});

const search = ref('');

const filteredExams = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    if (!keyword) return props.exams.data ?? [];

    return (props.exams.data ?? []).filter((exam) => {
        return [
            exam.title,
            exam.subject?.name,
            exam.subject?.code,
            exam.creator?.name,
        ].some((value) => String(value ?? '').toLowerCase().includes(keyword));
    });
});

const formatDate = (date) => {
    if (!date) return 'Chưa cập nhật';

    return new Date(date).toLocaleDateString('vi-VN');
};
</script>

<template>
    <Head title="Danh sách đề thi" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <p class="text-sm font-medium text-indigo-500">
                    KHÔNG GIAN HỌC TẬP
                </p>
                <h2 class="mt-1 text-2xl font-bold text-gray-800">
                    Danh sách đề thi
                </h2>
            </div>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Banner -->
                <div class="overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-500 via-violet-500 to-pink-400 p-7 text-white shadow-lg sm:p-9">
                    <div class="max-w-2xl">
                        <span class="rounded-full bg-white/20 px-4 py-1.5 text-sm font-medium">
                            ✨ EduExam dành cho sinh viên
                        </span>

                        <h1 class="mt-5 text-3xl font-extrabold sm:text-4xl">
                            Chinh phục tri thức
                        </h1>

                        <p class="mt-3 text-sm leading-6 text-white/90 sm:text-base">
                            Khám phá các đề thi đã được giảng viên xuất bản.
                            Hãy chuẩn bị thật tốt và hoàn thành bài thi của bạn!
                        </p>
                    </div>
                </div>

                <!-- Thống kê -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-sky-100 bg-sky-50 p-5">
                        <p class="text-sm font-medium text-sky-600">
                            Đề thi trong trang hiện tại
                        </p>
                        <p class="mt-2 text-3xl font-bold text-sky-700">
                            {{ exams.data?.length ?? 0 }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-violet-100 bg-violet-50 p-5">
                        <p class="text-sm font-medium text-violet-600">
                            Tổng số đề thi
                        </p>
                        <p class="mt-2 text-3xl font-bold text-violet-700">
                            {{ exams.total ?? 0 }}
                        </p>
                    </div>
                </div>

                <!-- Tìm kiếm -->
                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="text-lg font-bold text-gray-800">
                                📚 Đề thi dành cho bạn
                            </h2>
                            <p class="mt-1 text-sm text-gray-500">
                                Chỉ hiển thị những đề thi đã được xuất bản.
                            </p>
                        </div>

                        <div class="w-full sm:max-w-sm">
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Tìm theo tên đề, môn học..."
                                class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:border-indigo-400 focus:ring-indigo-200"
                            />
                        </div>
                    </div>
                </div>

                <!-- Danh sách đề thi -->
                <div v-if="filteredExams.length" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    <div
                        v-for="(exam, index) in filteredExams"
                        :key="exam.id"
                        class="group flex flex-col rounded-2xl border border-gray-100 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-2xl text-xl"
                                :class="[
                                    'bg-sky-100 text-sky-600',
                                    'bg-violet-100 text-violet-600',
                                    'bg-pink-100 text-pink-600',
                                    'bg-emerald-100 text-emerald-600',
                                    'bg-orange-100 text-orange-600',
                                ][index % 5]"
                            >
                                📝
                            </div>

                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-600">
                                ● Đã xuất bản
                            </span>
                        </div>

                        <div class="mt-5 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-500">
                                {{ exam.subject?.code ?? 'MÔN HỌC' }}
                            </p>

                            <h3 class="mt-2 line-clamp-2 text-lg font-bold text-gray-800">
                                {{ exam.title }}
                            </h3>

                            <p class="mt-2 text-sm text-gray-500">
                                {{ exam.subject?.name ?? 'Chưa cập nhật môn học' }}
                            </p>

                            <p v-if="exam.description" class="mt-3 line-clamp-2 text-sm text-gray-500">
                                {{ exam.description }}
                            </p>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3 border-t border-gray-100 pt-4">
                            <div class="rounded-xl bg-sky-50 p-3">
                                <p class="text-xs text-sky-600">Thời gian</p>
                                <p class="mt-1 font-bold text-sky-800">
                                    {{ exam.duration_minutes }} phút
                                </p>
                            </div>

                            <div class="rounded-xl bg-violet-50 p-3">
                                <p class="text-xs text-violet-600">Số câu hỏi</p>
                                <p class="mt-1 font-bold text-violet-800">
                                    {{ exam.questions_count ?? 0 }} câu
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-2 text-xs text-gray-400">
                            <span>Giảng viên: {{ exam.creator?.name ?? 'Chưa cập nhật' }}</span>
                            <span>{{ formatDate(exam.created_at) }}</span>
                        </div>

                        <!-- Nút xem chi tiết -->
                        <div class="mt-5">
                            <Link
                                :href="route('student.exams.show', exam.id)"
                                class="flex w-full items-center justify-center rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600 focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2"
                            >
                                Xem chi tiết đề thi
                                <span class="ml-2">→</span>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Không có kết quả -->
                <div v-else class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center">
                    <div class="text-5xl">📭</div>

                    <h3 class="mt-4 text-lg font-bold text-gray-800">
                        {{ search ? 'Không tìm thấy đề thi phù hợp' : 'Chưa có đề thi nào được xuất bản' }}
                    </h3>

                    <p class="mt-2 text-sm text-gray-500">
                        {{ search
                            ? 'Thử tìm kiếm bằng tên môn học hoặc tên đề thi khác nhé.'
                            : 'Các đề thi sẽ xuất hiện tại đây khi giảng viên xuất bản.' }}
                    </p>
                </div>

                <!-- Phân trang -->
                <div v-if="exams.links?.length > 3" class="flex flex-wrap justify-center gap-2">
                    <template v-for="(link, index) in exams.links" :key="index">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="rounded-lg border px-4 py-2 text-sm"
                            :class="link.active
                                ? 'border-indigo-500 bg-indigo-500 text-white'
                                : 'border-gray-200 bg-white text-gray-600 hover:bg-indigo-50'"
                            v-html="link.label"
                        />

                        <span
                            v-else
                            class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-2 text-sm text-gray-300"
                            v-html="link.label"
                        />
                    </template>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
