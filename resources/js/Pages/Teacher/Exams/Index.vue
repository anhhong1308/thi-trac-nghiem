
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    exams: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0 }),
    },
    subjects: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            total: 0,
            draft: 0,
            published: 0,
            closed: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            status: '',
            subject_id: '',
        }),
    },
});

const search = ref(props.filters.search ?? '');
const selectedStatus = ref(props.filters.status ?? '');
const selectedSubject = ref(
    props.filters.subject_id ? String(props.filters.subject_id) : ''
);

const statusConfig = {
    draft: {
        label: 'Bản nháp',
        class: 'bg-amber-100 text-amber-700 ring-amber-200',
    },
    published: {
        label: 'Đã xuất bản',
        class: 'bg-emerald-100 text-emerald-700 ring-emerald-200',
    },
    closed: {
        label: 'Đã đóng',
        class: 'bg-slate-100 text-slate-600 ring-slate-200',
    },
};

const applyFilters = () => {
    router.get(
        route('teacher.exams.index'),
        {
            search: search.value || undefined,
            status: selectedStatus.value || undefined,
            subject_id: selectedSubject.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const resetFilters = () => {
    search.value = '';
    selectedStatus.value = '';
    selectedSubject.value = '';

    router.get(
        route('teacher.exams.index'),
        {},
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const updateStatus = (exam, newStatus) => {
    const messages = {
        published: `Bạn có chắc chắn muốn xuất bản đề thi "${exam.title}" không?`,
        closed: `Bạn có chắc chắn muốn đóng đề thi "${exam.title}" không?`,
    };

    if (!confirm(messages[newStatus])) return;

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

const canEdit = (exam) => {
    return (
        exam.status === 'draft' &&
        Number(exam.attempts_count) === 0 &&
        Number(exam.variants_count) === 0
    );
};

const canDelete = (exam) => canEdit(exam);

const deleteExam = (exam) => {
    if (!canDelete(exam)) return;

    if (
        confirm(
            `Bạn có chắc chắn muốn xóa đề thi "${exam.title}" không?`
        )
    ) {
        router.delete(route('teacher.exams.destroy', exam.id), {
            preserveScroll: true,
        });
    }
};

const formatDate = (date) => {
    if (!date) return '—';

    return new Date(date).toLocaleDateString('vi-VN');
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

                <!-- Tiêu đề -->
                <div class="mb-8 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                    <div>
                        <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-violet-100 px-3 py-1 text-xs font-semibold text-violet-700">
                            <span>✨</span>
                            <span>EDUEXAM · TEACHER</span>
                        </div>

                        <h1 class="text-3xl font-extrabold text-slate-800">
                            Kho đề thi 📝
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

                <!-- Thống kê tổng quan -->
                <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-3xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-sky-700">
                                Tổng số đề thi
                            </p>
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-sky-100 text-2xl">
                                📚
                            </span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold text-sky-800">
                            {{ summary.total }}
                        </p>
                        <p class="mt-1 text-xs text-sky-600">
                            Tất cả đề thi đã tạo
                        </p>
                    </div>

                    <div class="rounded-3xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-amber-700">
                                Bản nháp
                            </p>
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-100 text-2xl">
                                📋
                            </span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold text-amber-800">
                            {{ summary.draft }}
                        </p>
                        <p class="mt-1 text-xs text-amber-600">
                            Đang trong quá trình chuẩn bị
                        </p>
                    </div>

                    <div class="rounded-3xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-emerald-700">
                                Đã xuất bản
                            </p>
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-100 text-2xl">
                                🚀
                            </span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold text-emerald-800">
                            {{ summary.published }}
                        </p>
                        <p class="mt-1 text-xs text-emerald-600">
                            Đang mở cho sinh viên dự thi
                        </p>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-slate-600">
                                Đã đóng
                            </p>
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-100 text-2xl">
                                🔒
                            </span>
                        </div>
                        <p class="mt-3 text-3xl font-extrabold text-slate-700">
                            {{ summary.closed }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Đề thi đã ngừng tiếp nhận lượt thi
                        </p>
                    </div>
                </div>

                <!-- Bộ lọc -->
                <div class="mb-6 rounded-3xl border border-violet-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-xl">
                            🔎
                        </span>
                        <div>
                            <h3 class="font-bold text-slate-800">
                                Tìm kiếm và lọc đề thi
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Tìm theo tên đề thi, môn học hoặc mã môn học.
                            </p>
                        </div>
                    </div>

                    <form
                        class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4"
                        @submit.prevent="applyFilters"
                    >
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Nhập tên đề thi hoặc môn học..."
                            class="rounded-xl border-slate-200 text-sm shadow-sm focus:border-violet-400 focus:ring-violet-300"
                        />

                        <select
                            v-model="selectedSubject"
                            class="rounded-xl border-slate-200 text-sm shadow-sm focus:border-violet-400 focus:ring-violet-300"
                        >
                            <option value="">Tất cả môn học</option>
                            <option
                                v-for="subject in subjects"
                                :key="subject.id"
                                :value="String(subject.id)"
                            >
                                {{ subject.name }} ({{ subject.code }})
                            </option>
                        </select>

                        <select
                            v-model="selectedStatus"
                            class="rounded-xl border-slate-200 text-sm shadow-sm focus:border-violet-400 focus:ring-violet-300"
                        >
                            <option value="">Tất cả trạng thái</option>
                            <option value="draft">Bản nháp</option>
                            <option value="published">Đã xuất bản</option>
                            <option value="closed">Đã đóng</option>
                        </select>

                        <div class="flex gap-2">
                            <button
                                type="submit"
                                class="flex-1 rounded-xl bg-violet-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-600"
                            >
                                🔍 Tìm kiếm
                            </button>

                            <button
                                type="button"
                                @click="resetFilters"
                                class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100"
                            >
                                Đặt lại
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Danh sách đề thi -->
                <div class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-sm">
                    <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">
                                Danh sách đề thi
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Các đề thi do bạn tạo và quản lý.
                            </p>
                        </div>

                        <span class="w-fit rounded-full bg-violet-100 px-3 py-1.5 text-sm font-semibold text-violet-700">
                            {{ exams.total }} kết quả
                        </span>
                    </div>

                    <div v-if="exams.data && exams.data.length > 0" class="overflow-x-auto">
                        <table class="w-full min-w-[1450px]">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-6 py-4">Tên đề thi</th>
                                    <th class="px-6 py-4">Môn học</th>
                                    <th class="px-6 py-4 text-center">Số câu hỏi</th>
                                    <th class="px-6 py-4 text-center">Thời gian</th>
                                    <th class="px-6 py-4 text-center">Lượt thi</th>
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
                                            <span v-if="Number(exam.variants_count) > 0">
                                                · {{ exam.variants_count }} mã đề
                                            </span>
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
                                        <span class="rounded-xl bg-pink-100 px-3 py-1.5 text-sm font-semibold text-pink-700">
                                            {{ exam.attempts_count ?? 0 }} lượt
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-center">
                                        <span
                                            class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset"
                                            :class="(statusConfig[exam.status] ?? statusConfig.draft).class"
                                        >
                                            {{ (statusConfig[exam.status] ?? statusConfig.draft).label }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-center text-sm text-slate-500">
                                        {{ formatDate(exam.created_at) }}
                                    </td>

                                    <!-- Các thao tác -->
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            <!-- Xem đề thi -->
                                            <Link
                                                :href="route('teacher.exams.show', exam.id)"
                                                class="whitespace-nowrap rounded-lg bg-sky-100 px-3 py-2 text-sm font-semibold text-sky-700 transition hover:bg-sky-200"
                                            >
                                                👁 Xem
                                            </Link>

                                            <!-- Thống kê đề thi -->
                                            <Link
                                                :href="route('teacher.exams.statistics', exam.id)"
                                                class="whitespace-nowrap rounded-lg bg-indigo-100 px-3 py-2 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-200"
                                            >
                                                📊 Thống kê
                                            </Link>

                                            <!-- Theo dõi thi -->
                                            <Link
                                                v-if="Number(exam.attempts_count) > 0"
                                                :href="route('teacher.exams.monitoring', exam.id)"
                                                class="whitespace-nowrap rounded-lg bg-teal-100 px-3 py-2 text-sm font-semibold text-teal-700 transition hover:bg-teal-200"
                                            >
                                                👁️ Theo dõi thi
                                            </Link>

                                            <!-- Sửa đề thi -->
                                            <Link
                                                v-if="canEdit(exam)"
                                                :href="route('teacher.exams.edit', exam.id)"
                                                class="whitespace-nowrap rounded-lg bg-violet-100 px-3 py-2 text-sm font-semibold text-violet-700 transition hover:bg-violet-200"
                                            >
                                                ✏️ Sửa
                                            </Link>

                                            <!-- Xóa đề thi -->
                                            <button
                                                v-if="canDelete(exam)"
                                                type="button"
                                                @click="deleteExam(exam)"
                                                class="whitespace-nowrap rounded-lg bg-rose-100 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-200"
                                            >
                                                🗑 Xóa
                                            </button>

                                            <!-- Xuất bản -->
                                            <button
                                                v-if="exam.status === 'draft'"
                                                type="button"
                                                @click="updateStatus(exam, 'published')"
                                                class="whitespace-nowrap rounded-lg bg-emerald-100 px-3 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-200"
                                            >
                                                🚀 Xuất bản
                                            </button>

                                            <!-- Đóng đề thi -->
                                            <button
                                                v-if="exam.status === 'published'"
                                                type="button"
                                                @click="updateStatus(exam, 'closed')"
                                                class="whitespace-nowrap rounded-lg bg-amber-100 px-3 py-2 text-sm font-semibold text-amber-700 transition hover:bg-amber-200"
                                            >
                                                🔒 Đóng
                                            </button>

                                            <!-- Mở lại đề thi -->
                                            <button
                                                v-if="exam.status === 'closed'"
                                                type="button"
                                                @click="updateStatus(exam, 'published')"
                                                class="whitespace-nowrap rounded-lg bg-emerald-100 px-3 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-200"
                                            >
                                                🔓 Mở lại
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Không có kết quả -->
                    <div v-else class="px-6 py-16 text-center">
                        <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-violet-100 text-4xl">
                            📝
                        </div>

                        <h3 class="mt-5 text-lg font-bold text-slate-800">
                            Chưa tìm thấy đề thi phù hợp
                        </h3>

                        <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                            Hãy thay đổi từ khóa hoặc bộ lọc để tìm kiếm lại.
                        </p>

                        <div class="mt-6 flex flex-wrap justify-center gap-3">
                            <button
                                v-if="search || selectedStatus || selectedSubject"
                                type="button"
                                @click="resetFilters"
                                class="rounded-xl border border-violet-200 bg-violet-50 px-5 py-3 font-semibold text-violet-700 transition hover:bg-violet-100"
                            >
                                Xóa bộ lọc
                            </button>

                            <Link
                                :href="route('teacher.exams.create')"
                                class="rounded-xl bg-violet-500 px-5 py-3 font-semibold text-white transition hover:bg-violet-600"
                            >
                                ＋ Tạo đề thi mới
                            </Link>
                        </div>
                    </div>

                    <!-- Phân trang -->
                    <div
                        v-if="exams.links && exams.links.length > 3"
                        class="flex flex-wrap justify-center gap-2 border-t border-slate-100 px-6 py-5"
                    >
                        <template
                            v-for="(link, index) in exams.links"
                            :key="index"
                        >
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
