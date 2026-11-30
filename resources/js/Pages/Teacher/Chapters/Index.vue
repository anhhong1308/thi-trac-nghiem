
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed, nextTick } from 'vue';

const props = defineProps({
    chapters: {
        type: Object,
        default: () => ({ data: [], links: [] }),
    },
    subjects: {
        type: Array,
        default: () => [],
    },
});

const showForm = ref(false);
const formSection = ref(null);
const editingChapter = ref(null);
const search = ref('');
const filterSubject = ref('');

const form = useForm({
    subject_id: '',
    name: '',
    description: '',
    order: 1,
    is_active: true,
});

const filteredChapters = computed(() => {
    return (props.chapters.data || []).filter(chapter => {
        const matchSearch =
            (chapter.name || '').toLowerCase().includes(search.value.toLowerCase());

        const matchSubject =
            !filterSubject.value ||
            String(chapter.subject_id) === String(filterSubject.value);

        return matchSearch && matchSubject;
    });
});

// Cuộn mượt đến biểu mẫu
async function scrollToForm() {
    await nextTick();

    formSection.value?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
    });
}

// Mở biểu mẫu thêm chương
async function openCreate() {
    editingChapter.value = null;

    form.reset();
    form.clearErrors();

    form.subject_id = props.subjects[0]?.id || '';
    form.order = 1;
    form.is_active = true;

    showForm.value = true;

    await scrollToForm();
}

// Mở biểu mẫu sửa chương
async function openEdit(chapter) {
    editingChapter.value = chapter;

    form.clearErrors();
    form.subject_id = chapter.subject_id;
    form.name = chapter.name;
    form.description = chapter.description || '';
    form.order = chapter.order;
    form.is_active = Boolean(chapter.is_active);

    showForm.value = true;

    await scrollToForm();
}

// Đóng biểu mẫu
function closeForm() {
    showForm.value = false;
    editingChapter.value = null;
    form.reset();
    form.clearErrors();
}

// Lưu chương
function submit() {
    if (editingChapter.value) {
        form.put(route('teacher.chapters.update', editingChapter.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                closeForm();
            },
        });
    } else {
        form.post(route('teacher.chapters.store'), {
            preserveScroll: true,
            onSuccess: () => {
                closeForm();
            },
        });
    }
}

// Xóa chương
function deleteChapter(chapter) {
    if (!confirm(`Bạn có chắc muốn xóa chương "${chapter.name}" không?`)) {
        return;
    }

    router.delete(route('teacher.chapters.destroy', chapter.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Quản lý chương" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold text-gray-800">
                    Quản lý chương
                </h2>

                <button
                    type="button"
                    @click="openCreate"
                    class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                >
                    + Thêm chương
                </button>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Form thêm / sửa chương -->
                <div
                    v-if="showForm"
                    ref="formSection"
                    class="scroll-mt-8 rounded-xl border border-indigo-100 bg-white p-6 shadow-md"
                >
                    <div class="mb-5 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-800">
                            {{ editingChapter ? 'Cập nhật chương' : 'Thêm chương mới' }}
                        </h3>

                        <button
                            type="button"
                            @click="closeForm"
                            class="rounded-lg px-3 py-1 text-gray-500 transition hover:bg-gray-100 hover:text-gray-800"
                        >
                            ✕
                        </button>
                    </div>

                    <form @submit.prevent="submit" class="space-y-4">

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Môn học
                            </label>

                            <select
                                v-model="form.subject_id"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                                <option value="" disabled>
                                    -- Chọn môn học --
                                </option>

                                <option
                                    v-for="subject in subjects"
                                    :key="subject.id"
                                    :value="subject.id"
                                >
                                    {{ subject.name }} ({{ subject.code }})
                                </option>
                            </select>

                            <div v-if="form.errors.subject_id" class="mt-1 text-sm text-red-600">
                                {{ form.errors.subject_id }}
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Tên chương
                            </label>

                            <input
                                v-model="form.name"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Ví dụ: Chương 1 - Tổng quan"
                                required
                            />

                            <div v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                                {{ form.errors.name }}
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Mô tả
                            </label>

                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Mô tả nội dung chương..."
                            ></textarea>

                            <div v-if="form.errors.description" class="mt-1 text-sm text-red-600">
                                {{ form.errors.description }}
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Thứ tự chương
                            </label>

                            <input
                                v-model.number="form.order"
                                type="number"
                                min="1"
                                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            />

                            <div v-if="form.errors.order" class="mt-1 text-sm text-red-600">
                                {{ form.errors.order }}
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <input
                                id="chapter_is_active"
                                v-model="form.is_active"
                                type="checkbox"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            />

                            <label for="chapter_is_active" class="text-sm text-gray-700">
                                Chương đang hoạt động
                            </label>
                        </div>

                        <div class="flex flex-wrap gap-3 border-t border-gray-100 pt-4">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-lg bg-indigo-600 px-5 py-2.5 font-medium text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ form.processing
                                    ? 'Đang lưu...'
                                    : editingChapter
                                        ? 'Cập nhật chương'
                                        : 'Lưu chương'
                                }}
                            </button>

                            <button
                                type="button"
                                @click="closeForm"
                                class="rounded-lg border border-gray-300 px-5 py-2.5 font-medium text-gray-700 transition hover:bg-gray-50"
                            >
                                Hủy
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Danh sách chương -->
                <div class="rounded-xl bg-white p-6 shadow-sm">
                    <h3 class="mb-2 text-lg font-semibold text-gray-800">
                        Danh sách chương
                    </h3>

                    <p class="mb-5 text-sm text-gray-500">
                        Quản lý chương theo từng môn học để phục vụ việc xây
                        dựng ngân hàng câu hỏi.
                    </p>

                    <div class="mb-5 grid gap-3 md:grid-cols-2">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Tìm kiếm tên chương..."
                            class="rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                        />

                        <select
                            v-model="filterSubject"
                            class="rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Tất cả môn học</option>

                            <option
                                v-for="subject in subjects"
                                :key="subject.id"
                                :value="subject.id"
                            >
                                {{ subject.name }}
                            </option>
                        </select>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-gray-600">
                                <tr>
                                    <th class="px-4 py-3">STT</th>
                                    <th class="px-4 py-3">Tên chương</th>
                                    <th class="px-4 py-3">Môn học</th>
                                    <th class="px-4 py-3">Thứ tự</th>
                                    <th class="px-4 py-3">Trạng thái</th>
                                    <th class="px-4 py-3 text-center">Thao tác</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y">
                                <tr
                                    v-for="(chapter, index) in filteredChapters"
                                    :key="chapter.id"
                                    class="transition hover:bg-indigo-50/40"
                                >
                                    <td class="px-4 py-3">
                                        {{ index + 1 }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-800">
                                            {{ chapter.name }}
                                        </div>

                                        <div class="text-xs text-gray-500">
                                            {{ chapter.description }}
                                        </div>
                                    </td>

                                    <td class="px-4 py-3">
                                        {{ chapter.subject?.name || '—' }}
                                    </td>

                                    <td class="px-4 py-3">
                                        {{ chapter.order }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <span
                                            :class="chapter.is_active
                                                ? 'bg-green-100 text-green-700'
                                                : 'bg-gray-100 text-gray-600'"
                                            class="rounded-full px-3 py-1 text-xs font-medium"
                                        >
                                            {{ chapter.is_active ? 'Hoạt động' : 'Ngừng hoạt động' }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3">
                                        <div class="flex justify-center gap-3">
                                            <button
                                                type="button"
                                                @click="openEdit(chapter)"
                                                class="font-medium text-indigo-600 hover:underline"
                                            >
                                                Sửa
                                            </button>

                                            <button
                                                type="button"
                                                @click="deleteChapter(chapter)"
                                                class="font-medium text-red-600 hover:underline"
                                            >
                                                Xóa
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="filteredChapters.length === 0">
                                    <td colspan="6" class="py-8 text-center text-gray-500">
                                        Chưa có chương nào.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Phân trang -->
                    <div
                        v-if="chapters.links?.length > 3"
                        class="mt-5 flex flex-wrap gap-2"
                    >
                        <button
                            v-for="(link, index) in chapters.links"
                            :key="index"
                            type="button"
                            @click="link.url && router.visit(link.url)"
                            :disabled="!link.url"
                            v-html="link.label"
                            :class="[
                                'rounded border px-3 py-2 text-sm',
                                link.active
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'bg-white text-gray-700 hover:bg-gray-50',
                                !link.url ? 'cursor-not-allowed opacity-50' : ''
                            ]"
                        />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
