
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    questions: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0, from: 0 }),
    },
});

const deleteQuestion = (id) => {
    if (confirm('Bạn có chắc chắn muốn xóa câu hỏi này không?')) {
        router.delete(route('teacher.questions.destroy', id));
    }
};

const questionType = (type) => {
    return type === 'single_choice'
        ? 'Một đáp án đúng'
        : 'Nhiều đáp án đúng';
};
</script>

<template>
    <Head title="Ngân hàng câu hỏi" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">
                        Ngân hàng câu hỏi
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Quản lý và xây dựng kho câu hỏi trắc nghiệm.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <!-- Import Excel / Word -->
                    <Link
                        :href="route('teacher.questions.import')"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-emerald-400 to-blue-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-emerald-500 hover:to-blue-600"
                    >
                        <span>📥</span>
                        Import câu hỏi
                    </Link>

                    <!-- Thêm câu hỏi -->
                    <Link
                        :href="route('teacher.questions.create')"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-blue-500 to-violet-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-blue-600 hover:to-violet-600"
                    >
                        <span>+</span>
                        Thêm câu hỏi
                    </Link>
                </div>
            </div>
        </template>

        <div class="min-h-full bg-[#F8FAFF] py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Banner -->
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50 via-white to-violet-50 p-6 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-2xl">
                            📚
                        </div>

                        <div>
                            <h1 class="text-xl font-bold text-slate-800">
                                Kho câu hỏi EduExam
                            </h1>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Quản lý câu hỏi theo môn học, chương và sáu mức độ nhận thức Bloom.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Thống kê -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-blue-100 bg-blue-50/70 p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-blue-700">
                                    Tổng số câu hỏi
                                </p>
                                <p class="mt-2 text-3xl font-bold text-blue-800">
                                    {{ questions.total }}
                                </p>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-2xl">
                                📝
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-violet-100 bg-violet-50/70 p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-violet-700">
                                    Câu hỏi đang hiển thị
                                </p>
                                <p class="mt-2 text-3xl font-bold text-violet-800">
                                    {{ questions.data.length }}
                                </p>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-100 text-2xl">
                                📋
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bảng câu hỏi -->
                <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5 sm:p-6">
                        <div>
                            <h3 class="font-bold text-slate-800">
                                Danh sách câu hỏi
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Xem, chỉnh sửa hoặc xóa câu hỏi trong ngân hàng.
                            </p>
                        </div>

                        <span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">
                            {{ questions.total }} câu hỏi
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[1050px] text-left text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="whitespace-nowrap px-5 py-4 font-semibold text-slate-600">
                                        STT
                                    </th>
                                    <th class="min-w-64 px-5 py-4 font-semibold text-slate-600">
                                        Nội dung câu hỏi
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-4 font-semibold text-slate-600">
                                        Môn học
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-4 font-semibold text-slate-600">
                                        Chương
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-4 font-semibold text-slate-600">
                                        Mức độ Bloom
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-4 font-semibold text-slate-600">
                                        Loại câu hỏi
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-4 text-center font-semibold text-slate-600">
                                        Thao tác
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="(question, index) in questions.data"
                                    :key="question.id"
                                    class="transition hover:bg-blue-50/40"
                                >
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                        {{ (questions.from || 1) + index }}
                                    </td>

                                    <td class="max-w-md px-5 py-4">
                                        <p class="font-medium leading-6 text-slate-700">
                                            {{ question.content }}
                                        </p>
                                    </td>

                                    <td class="px-5 py-4 text-slate-600">
                                        {{ question.subject?.name || '—' }}
                                    </td>

                                    <td class="px-5 py-4 text-slate-600">
                                        {{ question.chapter?.name || '—' }}
                                    </td>

                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full bg-violet-100 px-3 py-1.5 text-xs font-semibold text-violet-700">
                                            {{ question.bloom_level?.name || '—' }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-4">
                                        <span
                                            class="inline-flex rounded-full px-3 py-1.5 text-xs font-medium"
                                            :class="question.type === 'single_choice'
                                                ? 'bg-blue-100 text-blue-700'
                                                : 'bg-orange-100 text-orange-700'"
                                        >
                                            {{ questionType(question.type) }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <Link
                                                :href="route('teacher.questions.edit', question.id)"
                                                class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-100"
                                            >
                                                ✏️ Sửa
                                            </Link>

                                            <button
                                                type="button"
                                                @click="deleteQuestion(question.id)"
                                                class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-100"
                                            >
                                                🗑 Xóa
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Chưa có dữ liệu -->
                                <tr v-if="questions.data.length === 0">
                                    <td
                                        colspan="7"
                                        class="px-5 py-16 text-center"
                                    >
                                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-3xl">
                                            📝
                                        </div>

                                        <p class="mt-4 font-semibold text-slate-700">
                                            Chưa có câu hỏi nào trong ngân hàng.
                                        </p>

                                        <p class="mt-1 text-sm text-slate-500">
                                            Hãy thêm câu hỏi mới hoặc nhập câu hỏi từ file Excel/Word.
                                        </p>

                                        <div class="mt-5 flex flex-wrap justify-center gap-3">
                                            <Link
                                                :href="route('teacher.questions.create')"
                                                class="rounded-xl bg-blue-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-600"
                                            >
                                                + Thêm câu hỏi
                                            </Link>

                                            <Link
                                                :href="route('teacher.questions.import')"
                                                class="rounded-xl bg-gradient-to-r from-emerald-400 to-blue-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:from-emerald-500 hover:to-blue-600"
                                            >
                                                📥 Import câu hỏi
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Phân trang -->
                    <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <span class="text-sm text-slate-500">
                            Tổng số: {{ questions.total }} câu hỏi
                        </span>

                        <div class="flex flex-wrap gap-2">
                            <Link
                                v-for="link in questions.links"
                                :key="link.label"
                                :href="link.url || '#'"
                                v-html="link.label"
                                class="rounded-lg border px-3 py-2 text-sm transition"
                                :class="{
                                    'border-blue-500 bg-blue-500 font-semibold text-white': link.active,
                                    'border-slate-200 text-slate-600 hover:bg-blue-50': !link.active && link.url,
                                    'pointer-events-none border-slate-100 text-slate-300 opacity-50': !link.url
                                }"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
