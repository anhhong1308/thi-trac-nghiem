
<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    subjects: {
        type: Array,
        default: () => [],
    },
    chapters: {
        type: Array,
        default: () => [],
    },
    bloomLevels: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    subject_id: '',
    chapter_id: '',
    bloom_level_id: '',
    content: '',
    type: 'single_choice',
    explanation: '',
    options: [
        { content: '', is_correct: false },
        { content: '', is_correct: false },
        { content: '', is_correct: false },
        { content: '', is_correct: false },
    ],
});

// Lọc chương theo môn học đã chọn
const filteredChapters = computed(() => {
    return props.chapters.filter(
        chapter => String(chapter.subject_id) === String(form.subject_id)
    );
});

// Lọc lỗi của các phương án
const optionErrors = computed(() => {
    return Object.entries(form.errors)
        .filter(([key]) => typeof key === 'string' && key.startsWith('options.'))
        .map(([key, message]) => ({ key, message }));
});

// Chọn một đáp án đúng
const selectSingleCorrect = (selectedIndex) => {
    form.options.forEach((option, index) => {
        option.is_correct = index === selectedIndex;
    });
};

// Chọn nhiều đáp án đúng
const selectMultipleCorrect = (selectedIndex, checked) => {
    form.options[selectedIndex].is_correct = checked;
};

// Thay đổi loại câu hỏi
const changeType = () => {
    form.options.forEach(option => {
        option.is_correct = false;
    });
};

// Thêm phương án
const addOption = () => {
    form.options.push({
        content: '',
        is_correct: false,
    });
};

// Xóa phương án
const removeOption = (index) => {
    if (form.options.length <= 2) return;

    form.options.splice(index, 1);
};

// Gửi biểu mẫu
const submit = () => {
    if (!form.subject_id) {
        alert('Vui lòng chọn môn học!');
        return;
    }

    if (!form.chapter_id) {
        alert('Vui lòng chọn chương học!');
        return;
    }

    if (!form.bloom_level_id) {
        alert('Vui lòng chọn mức độ Bloom!');
        return;
    }

    if (!form.content.trim()) {
        alert('Vui lòng nhập nội dung câu hỏi!');
        return;
    }

    if (form.options.length < 2) {
        alert('Câu hỏi phải có ít nhất 2 phương án!');
        return;
    }

    const hasEmptyOption = form.options.some(
        option => !option.content.trim()
    );

    if (hasEmptyOption) {
        alert('Vui lòng nhập đầy đủ nội dung các phương án!');
        return;
    }

    const correctCount = form.options.filter(
        option => option.is_correct === true
    ).length;

    if (form.type === 'single_choice' && correctCount !== 1) {
        alert('Câu hỏi một đáp án phải có chính xác 1 đáp án đúng!');
        return;
    }

    if (form.type === 'multiple_choice' && correctCount < 1) {
        alert('Câu hỏi nhiều đáp án phải có ít nhất 1 đáp án đúng!');
        return;
    }

    form.transform(data => ({
        ...data,
        options: data.options.map(option => ({
            content: option.content.trim(),
            is_correct: Boolean(option.is_correct),
        })),
    }));

    form.post(route('teacher.questions.store'), {
        preserveScroll: true,

        onSuccess: () => {
            console.log('Lưu câu hỏi thành công.');
        },

        onError: (errors) => {
            console.error('Lỗi khi lưu câu hỏi:', errors);
        },

        onFinish: () => {
            form.transform(data => data);
        },
    });
};
</script>

<template>
    <Head title="Thêm câu hỏi mới" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-bold text-slate-800">
                    Thêm câu hỏi mới
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Tạo câu hỏi và thiết lập đáp án cho ngân hàng câu hỏi.
                </p>
            </div>
        </template>

        <div class="min-h-full bg-[#F8FAFF] py-8">
            <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Quay lại -->
                <div>
                    <Link
                        :href="route('teacher.questions.index')"
                        class="inline-flex items-center gap-2 rounded-xl border border-blue-100 bg-white px-4 py-2.5 text-sm font-semibold text-blue-600 shadow-sm transition hover:border-blue-200 hover:bg-blue-50"
                    >
                        <span>←</span>
                        Quay lại ngân hàng câu hỏi
                    </Link>
                </div>

                <!-- Tiêu đề -->
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50 via-white to-violet-50 p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-2xl">
                            ✨
                        </div>

                        <div>
                            <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">
                                Tạo câu hỏi mới
                            </h1>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Điền thông tin môn học, chương, mức độ Bloom và thiết lập các phương án trả lời.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Biểu mẫu -->
                <form
                    @submit.prevent="submit"
                    class="space-y-7 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-8"
                >
                    <!-- Thông tin phân loại -->
                    <section class="space-y-5">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-100 text-lg">
                                📚
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800">
                                    Thông tin phân loại
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Xác định vị trí của câu hỏi trong ngân hàng.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <!-- Môn học -->
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-slate-700">
                                    Môn học <span class="text-rose-500">*</span>
                                </label>

                                <select
                                    v-model="form.subject_id"
                                    @change="form.chapter_id = ''"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100"
                                    required
                                >
                                    <option value="">-- Chọn môn học --</option>
                                    <option
                                        v-for="subject in props.subjects"
                                        :key="subject.id"
                                        :value="subject.id"
                                    >
                                        {{ subject.name }}
                                    </option>
                                </select>

                                <p
                                    v-if="form.errors.subject_id"
                                    class="mt-1.5 text-sm text-rose-600"
                                >
                                    {{ form.errors.subject_id }}
                                </p>
                            </div>

                            <!-- Chương học -->
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-slate-700">
                                    Chương học <span class="text-rose-500">*</span>
                                </label>

                                <select
                                    v-model="form.chapter_id"
                                    :disabled="!form.subject_id"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 transition focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-60"
                                    required
                                >
                                    <option value="">-- Chọn chương --</option>
                                    <option
                                        v-for="chapter in filteredChapters"
                                        :key="chapter.id"
                                        :value="chapter.id"
                                    >
                                        {{ chapter.name }}
                                    </option>
                                </select>

                                <p
                                    v-if="form.errors.chapter_id"
                                    class="mt-1.5 text-sm text-rose-600"
                                >
                                    {{ form.errors.chapter_id }}
                                </p>

                                <p
                                    v-if="form.subject_id && filteredChapters.length === 0"
                                    class="mt-1.5 text-xs text-amber-600"
                                >
                                    Môn học này chưa có chương được thiết lập.
                                </p>
                            </div>

                            <!-- Mức độ Bloom -->
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-sm font-semibold text-slate-700">
                                    Mức độ Bloom <span class="text-rose-500">*</span>
                                </label>

                                <select
                                    v-model="form.bloom_level_id"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-100"
                                    required
                                >
                                    <option value="">-- Chọn mức độ Bloom --</option>
                                    <option
                                        v-for="level in props.bloomLevels"
                                        :key="level.id"
                                        :value="level.id"
                                    >
                                        {{ level.name }}
                                    </option>
                                </select>

                                <p
                                    v-if="form.errors.bloom_level_id"
                                    class="mt-1.5 text-sm text-rose-600"
                                >
                                    {{ form.errors.bloom_level_id }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Nội dung câu hỏi -->
                    <section class="space-y-5">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-100 text-lg">
                                ✏️
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800">
                                    Nội dung câu hỏi
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Nhập nội dung và lựa chọn hình thức trả lời.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Nội dung câu hỏi <span class="text-rose-500">*</span>
                            </label>

                            <textarea
                                v-model="form.content"
                                rows="5"
                                class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 text-slate-700 transition placeholder:text-slate-400 focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-100"
                                placeholder="Nhập nội dung câu hỏi..."
                                required
                            ></textarea>

                            <p
                                v-if="form.errors.content"
                                class="mt-1.5 text-sm text-rose-600"
                            >
                                {{ form.errors.content }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Loại câu hỏi
                            </label>

                            <select
                                v-model="form.type"
                                @change="changeType"
                                class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 transition focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-100"
                            >
                                <option value="single_choice">
                                    Một đáp án đúng
                                </option>
                                <option value="multiple_choice">
                                    Nhiều đáp án đúng
                                </option>
                            </select>

                            <p class="mt-1.5 text-xs text-slate-500">
                                {{
                                    form.type === 'single_choice'
                                        ? 'Mỗi câu hỏi chỉ được chọn một phương án đúng.'
                                        : 'Câu hỏi có thể có từ một phương án đúng trở lên.'
                                }}
                            </p>
                        </div>
                    </section>

                    <!-- Phương án trả lời -->
                    <section class="space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-lg">
                                    ☑️
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-800">
                                        Các phương án trả lời
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        Đánh dấu phương án đúng của câu hỏi.
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="addOption"
                                class="rounded-xl bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-600 transition hover:bg-blue-100"
                            >
                                + Thêm phương án
                            </button>
                        </div>

                        <div class="space-y-3">
                            <div
                                v-for="(option, index) in form.options"
                                :key="index"
                                class="flex flex-col gap-3 rounded-xl border p-4 transition sm:flex-row sm:items-center"
                                :class="option.is_correct
                                    ? 'border-emerald-300 bg-emerald-50/70'
                                    : 'border-slate-200 bg-slate-50/70'"
                            >
                                <label
                                    :for="`correct-option-${index}`"
                                    class="flex shrink-0 cursor-pointer items-center gap-2"
                                >
                                    <input
                                        v-if="form.type === 'single_choice'"
                                        :id="`correct-option-${index}`"
                                        type="radio"
                                        name="correct_option"
                                        :checked="option.is_correct"
                                        @change="selectSingleCorrect(index)"
                                        class="h-5 w-5 cursor-pointer accent-emerald-600"
                                    />

                                    <input
                                        v-else
                                        :id="`correct-option-${index}`"
                                        type="checkbox"
                                        :checked="option.is_correct"
                                        @change="selectMultipleCorrect(index, $event.target.checked)"
                                        class="h-5 w-5 cursor-pointer accent-emerald-600"
                                    />

                                    <span class="font-bold text-slate-700">
                                        {{ String.fromCharCode(65 + index) }}.
                                    </span>
                                </label>

                                <input
                                    v-model="option.content"
                                    type="text"
                                    class="min-w-0 flex-1 rounded-xl border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                                    :placeholder="`Nhập phương án ${String.fromCharCode(65 + index)}...`"
                                    required
                                />

                                <div class="flex items-center justify-between gap-3 sm:justify-end">
                                    <span
                                        v-if="option.is_correct"
                                        class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700"
                                    >
                                        Đáp án đúng
                                    </span>

                                    <button
                                        type="button"
                                        @click="removeOption(index)"
                                        :disabled="form.options.length <= 2"
                                        class="rounded-lg px-3 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-30"
                                    >
                                        Xóa
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-blue-100 bg-blue-50/70 p-4 text-sm leading-6 text-blue-700">
                            <p class="font-semibold">Hướng dẫn chọn đáp án</p>
                            <p v-if="form.type === 'single_choice'" class="mt-1">
                                Chọn nút tròn bên cạnh phương án để xác định một đáp án đúng.
                            </p>
                            <p v-else class="mt-1">
                                Chọn các ô vuông bên cạnh những phương án đúng. Câu hỏi phải có ít nhất một đáp án đúng.
                            </p>
                        </div>

                        <p
                            v-if="form.errors.options"
                            class="text-sm text-rose-600"
                        >
                            {{ form.errors.options }}
                        </p>

                        <p
                            v-for="item in optionErrors"
                            :key="item.key"
                            class="text-sm text-rose-600"
                        >
                            {{ item.message }}
                        </p>
                    </section>

                    <!-- Giải thích -->
                    <section class="space-y-3">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-100 text-lg">
                                💡
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800">
                                    Giải thích đáp án
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Phần này không bắt buộc.
                                </p>
                            </div>
                        </div>

                        <textarea
                            v-model="form.explanation"
                            rows="3"
                            class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 transition placeholder:text-slate-400 focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-100"
                            placeholder="Nhập giải thích đáp án..."
                        ></textarea>
                    </section>

                    <!-- Lỗi tổng quát -->
                    <div
                        v-if="form.hasErrors"
                        class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"
                    >
                        Có lỗi khi lưu câu hỏi. Vui lòng kiểm tra lại các thông tin đã nhập.
                    </div>

                    <!-- Nút thao tác -->
                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
                        <Link
                            :href="route('teacher.questions.index')"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Hủy
                        </Link>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-blue-500 to-violet-500 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:from-blue-600 hover:to-violet-600 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{
                                form.processing
                                    ? 'Đang lưu câu hỏi...'
                                    : '✓ Lưu câu hỏi'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
