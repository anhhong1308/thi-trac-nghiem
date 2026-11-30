<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    question: {
        type: Object,
        required: true,
    },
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
    subject_id: String(props.question.subject_id ?? ''),
    chapter_id: String(props.question.chapter_id ?? ''),
    bloom_level_id: String(props.question.bloom_level_id ?? ''),
    content: props.question.content ?? '',
    type: props.question.type ?? 'single_choice',
    explanation: props.question.explanation ?? '',
    options: (props.question.options ?? [])
        .sort((a, b) => (a.position ?? a.id) - (b.position ?? b.id))
        .map(option => ({
            content: option.content ?? '',
            is_correct: Boolean(option.is_correct),
        })),
});

const filteredChapters = computed(() => {
    return props.chapters.filter(
        chapter => String(chapter.subject_id) === String(form.subject_id)
    );
});

const optionErrors = computed(() => {
    return Object.entries(form.errors)
        .filter(([key]) => typeof key === 'string' && key.startsWith('options'))
        .map(([key, message]) => ({ key, message }));
});

const addOption = () => {
    form.options.push({
        content: '',
        is_correct: false,
    });
};

const removeOption = (index) => {
    if (form.options.length <= 2) {
        alert('Câu hỏi phải có ít nhất 2 phương án.');
        return;
    }

    form.options.splice(index, 1);
};

const selectType = (type) => {
    form.type = type;

    if (type === 'single_choice') {
        const firstCorrect = form.options.findIndex(
            option => option.is_correct
        );

        form.options.forEach((option, index) => {
            option.is_correct = index === firstCorrect;
        });
    }
};

const toggleCorrect = (index) => {
    if (form.type === 'single_choice') {
        form.options.forEach((option, i) => {
            option.is_correct = i === index;
        });
    } else {
        form.options[index].is_correct =
            !form.options[index].is_correct;
    }
};

const submit = () => {
    form.put(route('teacher.questions.update', props.question.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Chỉnh sửa câu hỏi" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-bold text-slate-800">
                    Chỉnh sửa câu hỏi
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Cập nhật nội dung, phân loại và đáp án câu hỏi.
                </p>
            </div>
        </template>

        <div class="min-h-full bg-[#F8FAFF] py-8">
            <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Quay lại -->
                <div>
                    <Link
                        :href="route('teacher.questions.index')"
                        class="inline-flex items-center gap-2 rounded-xl border border-blue-100 bg-white px-4 py-2.5 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-50"
                    >
                        ← Quay lại ngân hàng câu hỏi
                    </Link>
                </div>

                <!-- Tiêu đề -->
                <div class="overflow-hidden rounded-2xl border border-violet-100 bg-gradient-to-r from-violet-50 via-white to-blue-50 p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-violet-100 text-2xl">
                            ✏️
                        </div>

                        <div>
                            <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">
                                Chỉnh sửa câu hỏi
                            </h1>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Điều chỉnh thông tin và đáp án của câu hỏi trong ngân hàng.
                            </p>
                        </div>
                    </div>
                </div>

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
                                    Môn học, chương và mức độ nhận thức.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <!-- Môn học -->
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-slate-700">
                                    Môn học
                                </label>

                                <select
                                    v-model="form.subject_id"
                                    @change="form.chapter_id = ''"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100"
                                >
                                    <option value="">-- Chọn môn học --</option>
                                    <option
                                        v-for="subject in subjects"
                                        :key="subject.id"
                                        :value="String(subject.id)"
                                    >
                                        {{ subject.name }}
                                    </option>
                                </select>

                                <p v-if="form.errors.subject_id" class="mt-1.5 text-sm text-rose-600">
                                    {{ form.errors.subject_id }}
                                </p>
                            </div>

                            <!-- Chương -->
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-slate-700">
                                    Chương học
                                </label>

                                <select
                                    v-model="form.chapter_id"
                                    :disabled="!form.subject_id"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <option value="">-- Chọn chương --</option>
                                    <option
                                        v-for="chapter in filteredChapters"
                                        :key="chapter.id"
                                        :value="String(chapter.id)"
                                    >
                                        {{ chapter.name }}
                                    </option>
                                </select>

                                <p v-if="form.errors.chapter_id" class="mt-1.5 text-sm text-rose-600">
                                    {{ form.errors.chapter_id }}
                                </p>

                                <p
                                    v-if="form.subject_id && filteredChapters.length === 0"
                                    class="mt-1.5 text-xs text-amber-600"
                                >
                                    Môn học này chưa có chương được thiết lập.
                                </p>
                            </div>

                            <!-- Bloom -->
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-sm font-semibold text-slate-700">
                                    Mức độ Bloom
                                </label>

                                <select
                                    v-model="form.bloom_level_id"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-100"
                                >
                                    <option value="">-- Chọn mức độ --</option>
                                    <option
                                        v-for="level in bloomLevels"
                                        :key="level.id"
                                        :value="String(level.id)"
                                    >
                                        {{ level.name }}
                                    </option>
                                </select>

                                <p v-if="form.errors.bloom_level_id" class="mt-1.5 text-sm text-rose-600">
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
                                    Cập nhật nội dung và hình thức trả lời.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Nội dung câu hỏi
                            </label>

                            <textarea
                                v-model="form.content"
                                rows="5"
                                class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-100"
                                placeholder="Nhập nội dung câu hỏi..."
                            ></textarea>

                            <p v-if="form.errors.content" class="mt-1.5 text-sm text-rose-600">
                                {{ form.errors.content }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Loại câu hỏi
                            </label>

                            <select
                                :value="form.type"
                                @change="selectType($event.target.value)"
                                class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-violet-400 focus:bg-white focus:ring-2 focus:ring-violet-100"
                            >
                                <option value="single_choice">Một đáp án đúng</option>
                                <option value="multiple_choice">Nhiều đáp án đúng</option>
                            </select>
                        </div>
                    </section>

                    <!-- Phương án -->
                    <section class="space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-lg">
                                    ☑️
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-800">
                                        Danh sách phương án
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        Chọn phương án đúng cho câu hỏi.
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
                                <div class="flex flex-1 items-center gap-3">
                                    <span class="shrink-0 font-bold text-slate-600">
                                        {{ String.fromCharCode(65 + index) }}.
                                    </span>

                                    <input
                                        v-model="option.content"
                                        type="text"
                                        class="min-w-0 flex-1 rounded-xl border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-blue-400 focus:ring-2 focus:ring-blue-100"
                                        :placeholder="`Nội dung phương án ${index + 1}`"
                                    />
                                </div>

                                <div class="flex items-center justify-between gap-3 sm:justify-end">
                                    <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2">
                                        <input
                                            :type="form.type === 'single_choice' ? 'radio' : 'checkbox'"
                                            :name="form.type === 'single_choice' ? 'correct_option' : undefined"
                                            :checked="option.is_correct"
                                            @change="toggleCorrect(index)"
                                            class="h-4 w-4 cursor-pointer accent-emerald-600"
                                        />
                                        <span class="text-sm font-medium text-slate-700">
                                            Đúng
                                        </span>
                                    </label>

                                    <button
                                        type="button"
                                        @click="removeOption(index)"
                                        class="rounded-lg px-3 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50"
                                    >
                                        Xóa
                                    </button>
                                </div>
                            </div>
                        </div>

                        <p
                            v-for="item in optionErrors"
                            :key="item.key"
                            class="text-sm text-rose-600"
                        >
                            {{ item.message }}
                        </p>

                        <div class="rounded-xl border border-blue-100 bg-blue-50/70 p-4 text-sm leading-6 text-blue-700">
                            <p class="font-semibold">Hướng dẫn chọn đáp án</p>
                            <p v-if="form.type === 'single_choice'" class="mt-1">
                                Chọn nút tròn để xác định chính xác một phương án đúng.
                            </p>
                            <p v-else class="mt-1">
                                Chọn các ô vuông để đánh dấu một hoặc nhiều phương án đúng.
                            </p>
                        </div>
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
                                    Không bắt buộc.
                                </p>
                            </div>
                        </div>

                        <textarea
                            v-model="form.explanation"
                            rows="3"
                            class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-100"
                            placeholder="Nhập giải thích nếu có..."
                        ></textarea>
                    </section>

                    <!-- Lỗi tổng quát -->
                    <div
                        v-if="form.hasErrors"
                        class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"
                    >
                        Có lỗi khi cập nhật câu hỏi. Vui lòng kiểm tra lại thông tin.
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
                                    ? 'Đang cập nhật...'
                                    : '✓ Cập nhật câu hỏi'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
