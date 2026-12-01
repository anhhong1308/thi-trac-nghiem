
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    exams: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
            total: 0,
        }),
    },
});

const statusConfig = {
    draft: {
        label: 'Bản nháp',
        class: 'bg-amber-100 text-amber-700',
    },
    published: {
        label: 'Đã xuất bản',
        class: 'bg-emerald-100 text-emerald-700',
    },
    closed: {
        label: 'Đã đóng',
        class: 'bg-slate-100 text-slate-600',
    },
};

const deleteExam = (exam) => {
    if (confirm(`Bạn có chắc chắn muốn xóa đề thi "${exam.title}" không?`)) {
        router.delete(route('teacher.exams.destroy', exam.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Quản lý đề thi" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <p class="text-sm font-medium text-violet-500">
                    Không gian giảng viên
                </p>
                <h2 class="mt-1 text-2xl font-bold text-slate-800">
                    Quản lý đề thi
                </h2>
            </div>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <!-- Tiêu đề và nút tạo -->
                <div class="mb-8 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                    <div>
                        <h1 class="text-3xl font-extrabold text-slate-800">
                            Kho đề thi
                            <span class="ml-2">📝</span>
                        </h1>
                        <p class="mt-2 text-sm text-slate-500">
                            Tạo, quản lý và theo dõi các đề thi của bạn.
                        </p>
                    </div>

                    <Link
                        :href="route('teacher.exams.create')"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-violet-500 to-indigo-500 px-6 py-3 font-semibold text-white shadow-lg shadow-violet-200 transition hover:-translate-y-0.5 hover:shadow-xl"
                    >
                        <span class="text-xl">＋</span>
                        Tạo đề thi mới
                    </Link>
                </div>

                <!-- Thống kê -->
                <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-3xl border border-sky-100 bg-sky-50 p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-sky-700">
                                    Tổng số đề thi
                                </p>
                                <p class="mt-2 text-3xl font-extrabold text-sky-800">
                                    {{ exams.total ?? exams.data.length }}
                                </p>
                            </div>
                            <div class="rounded-2xl bg-white p-3 text-2xl">
                                📚
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-amber-100 bg-amber-50 p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-amber-700">
                                    Bản nháp
                                </p>
                                <p class="mt-2 text-3xl font-extrabold text-amber-800">
                                    {{ exams.data.filter(exam => exam.status === 'draft').length }}
                                </p>
                            </div>
                            <div class="rounded-2xl bg-white p-3 text-2xl">
                                📋
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-emerald-100 bg-emerald-50 p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-emerald-700">
                                    Đã xuất bản
                                </p>
                                <p class="mt-2 text-3xl font-extrabold text-emerald-800">
                                    {{ exams.data.filter(exam => exam.status === 'published').length }}
                                </p>
                            </div>
                            <div class="rounded-2xl bg-white p-3 text-2xl">
                                🚀
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Danh sách đề thi -->
                <div class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">
                                Danh sách đề thi
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Các đề thi do bạn tạo.
                            </p>
                        </div>

                        <span class="rounded-full bg-violet-100 px-3 py-1 text-sm font-semibold text-violet-700">
                            {{ exams.total ?? exams.data.length }} đề thi
                        </span>
                    </div>

                    <div v-if="exams.data.length > 0" class="overflow-x-auto">
                        <table class="w-full min-w-[1050px]">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-6 py-4">Tên đề thi</th>
                                    <th class="px-6 py-4">Môn học</th>
                                    <th class="px-6 py-4 text-center">Số câu hỏi</th>
                                    <th class="px-6 py-4 text-center">Thời gian</th>
                                    <th class="px-6 py-4 text-center">Trạng thái</th>
                                    <th class="px-6 py-4 text-center">Ngày tạo</th>
                                    <th class="px-6 py-4 text-center">Thao tác</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="exam in exams.data"
                                    :key="exam.id"
                                    class="transition hover:bg-violet-50/40"
                                >
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-slate-800">
                                            {{ exam.title }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            Mã đề #{{ exam.id }}
                                        </p>
                                    </td>

                                    <td class="px-6 py-4">
                                        <p class="font-medium text-slate-700">
                                            {{ exam.subject?.name ?? 'Chưa có môn học' }}
                                        </p>
                                        <p class="mt-1 text-xs text-slate-400">
                                            {{ exam.subject?.code ?? '' }}
                                        </p>
                                    </td>

                                    <td class="px-6 py-4 text-center">
                                        <span class="rounded-xl bg-sky-100 px-3 py-1.5 text-sm font-semibold text-sky-700">
                                            {{ exam.questions_count ?? 0 }} câu
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-center text-sm text-slate-600">
                                        {{ exam.duration_minutes }} phút
                                    </td>

                                    <td class="px-6 py-4 text-center">
                                        <span
                                            class="rounded-full px-3 py-1.5 text-xs font-semibold"
                                            :class="(statusConfig[exam.status] ?? statusConfig.draft).class"
                                        >
                                            {{ (statusConfig[exam.status] ?? statusConfig.draft).label }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-center text-sm text-slate-500">
                                        {{ new Date(exam.created_at).toLocaleDateString('vi-VN') }}
                                    </td>

                                    <!-- Các thao tác -->
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <Link
                                                :href="route('teacher.exams.show', exam.id)"
                                                title="Xem chi tiết"
                                                class="rounded-lg bg-sky-100 px-3 py-2 text-sm font-semibold text-sky-700 transition hover:bg-sky-200"
                                            >
                                                Xem
                                            </Link>

                                            <Link
                                                :href="route('teacher.exams.edit', exam.id)"
                                                title="Chỉnh sửa đề thi"
                                                class="rounded-lg bg-violet-100 px-3 py-2 text-sm font-semibold text-violet-700 transition hover:bg-violet-200"
                                            >
                                                Sửa
                                            </Link>

                                            <button
                                                type="button"
                                                title="Xóa đề thi"
                                                @click="deleteExam(exam)"
                                                class="rounded-lg bg-rose-100 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-200"
                                            >
                                                Xóa
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Danh sách trống -->
                    <div v-else class="px-6 py-16 text-center">
                        <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-violet-100 text-4xl">
                            📝
                        </div>

                        <h3 class="mt-5 text-lg font-bold text-slate-800">
                            Chưa có đề thi nào
                        </h3>

                        <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                            Hãy bắt đầu tạo đề thi đầu tiên từ ngân hàng câu hỏi của bạn.
                        </p>

                        <Link
                            :href="route('teacher.exams.create')"
                            class="mt-6 inline-flex items-center gap-2 rounded-xl bg-violet-500 px-5 py-3 font-semibold text-white transition hover:bg-violet-600"
                        >
                            ＋ Tạo đề thi ngay
                        </Link>
                    </div>

                    <!-- Phân trang -->
                    <div
                        v-if="exams.links && exams.links.length > 3"
                        class="flex flex-wrap justify-center gap-2 border-t border-slate-100 px-6 py-5"
                    >
                        <template v-for="(link, index) in exams.links" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-xl px-4 py-2 text-sm font-medium transition"
                                :class="link.active
                                    ? 'bg-violet-500 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-violet-100'"
                            >
                                <span v-html="link.label"></span>
                            </Link>

                            <span
                                v-else
                                class="rounded-xl bg-slate-50 px-4 py-2 text-sm text-slate-300"
                                v-html="link.label"
                            ></span>
                        </template>
                    </div>
                </div>

                <p class="mt-5 text-center text-xs text-slate-400">
                    ✨ EduExam – Hệ thống thi trắc nghiệm trực tuyến
                </p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
