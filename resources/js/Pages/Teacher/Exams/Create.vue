
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    subjects: { type: Array, default: () => [] },
    questions: { type: Array, default: () => [] },
    chapters: { type: Array, default: () => [] },
    bloomLevels: { type: Array, default: () => [] },
    matrixQuestionCounts: { type: Array, default: () => [] },
});

const mode = ref('manual');
const search = ref('');
const selectedChapter = ref('');
const selectedBloom = ref('');
const selectedType = ref('');

const form = useForm({
    generation_mode: 'manual',
    subject_id: '',
    title: '',
    description: '',
    duration_minutes: 60,
    questions: [],
    variant_count: 2,
    matrix: {},
});

const subjectChapters = computed(() =>
    props.chapters.filter(
        chapter => String(chapter.subject_id) === String(form.subject_id)
    )
);

const subjectQuestions = computed(() =>
    props.questions.filter(
        question => String(question.subject_id) === String(form.subject_id)
    )
);

const subjectBloomLevels = computed(() => {
    const availableIds = new Set(
        subjectQuestions.value
            .map(question => Number(question.bloom_level_id))
            .filter(Boolean)
    );

    return props.bloomLevels.filter(level =>
        availableIds.has(Number(level.id))
    );
});

function initializeMatrix() {
    const matrix = {};

    subjectChapters.value.forEach(chapter => {
        matrix[chapter.id] = {};

        props.bloomLevels.forEach(level => {
            matrix[chapter.id][level.id] = 0;
        });
    });

    form.matrix = matrix;
}

watch(
    () => form.subject_id,
    () => {
        form.questions = [];
        form.clearErrors();

        search.value = '';
        selectedChapter.value = '';
        selectedBloom.value = '';
        selectedType.value = '';

        initializeMatrix();
    }
);

watch(mode, value => {
    form.generation_mode = value;
    form.clearErrors();
});

const chapters = computed(() =>
    [...new Set(
        subjectQuestions.value
            .map(question => question.chapter?.name)
            .filter(Boolean)
    )]
);

const bloomNames = computed(() =>
    [...new Set(
        subjectQuestions.value
            .map(question => question.bloom_level?.name)
            .filter(Boolean)
    )]
);

const filteredQuestions = computed(() =>
    subjectQuestions.value.filter(question => {
        const matchesSearch =
            !search.value ||
            (question.content ?? '')
                .toLowerCase()
                .includes(search.value.toLowerCase());

        const matchesChapter =
            !selectedChapter.value ||
            question.chapter?.name === selectedChapter.value;

        const matchesBloom =
            !selectedBloom.value ||
            question.bloom_level?.name === selectedBloom.value;

        const matchesType =
            !selectedType.value ||
            question.type === selectedType.value;

        return matchesSearch &&
            matchesChapter &&
            matchesBloom &&
            matchesType;
    })
);

const selectedIds = computed(() =>
    form.questions.map(question => Number(question.id))
);

const selectedCount = computed(() => form.questions.length);

const totalScore = computed(() =>
    selectedCount.value > 0 ? 10 : 0
);

const matrixTotal = computed(() =>
    Object.values(form.matrix).reduce(
        (total, row) => total + Object.values(row).reduce(
            (sum, value) => sum + (Number(value) || 0),
            0
        ),
        0
    )
);

const matrixRows = computed(() =>
    subjectChapters.value.map(chapter => ({
        ...chapter,
        counts: subjectBloomLevels.value.map(level => ({
            ...level,
            count: getAvailableCount(chapter.id, level.id),
            selected: Number(
                form.matrix?.[chapter.id]?.[level.id] ?? 0
            ),
        })),
    }))
);

function getAvailableCount(chapterId, bloomId) {
    const item = props.matrixQuestionCounts.find(
        row =>
            Number(row.chapter_id) === Number(chapterId) &&
            Number(row.bloom_level_id) === Number(bloomId)
    );

    return item ? Number(item.total) : 0;
}

function setMatrixCount(chapterId, bloomId, value) {
    if (!form.matrix[chapterId]) {
        form.matrix[chapterId] = {};
    }

    const number = Math.max(0, Math.min(100, Number(value) || 0));
    const available = getAvailableCount(chapterId, bloomId);

    form.matrix[chapterId][bloomId] = Math.min(number, available);
    form.clearErrors('matrix');
}

function getQuestionScore(id) {
    const index = form.questions.findIndex(
        item => Number(item.id) === Number(id)
    );

    if (index === -1 || selectedCount.value === 0) return 0;

    const totalUnits = 10_000_000;
    const baseUnits = Math.floor(totalUnits / selectedCount.value);

    const scoreUnits = index === selectedCount.value - 1
        ? totalUnits - baseUnits * (selectedCount.value - 1)
        : baseUnits;

    return scoreUnits / 1_000_000;
}

function formatQuestionScore(id) {
    return getQuestionScore(id).toFixed(6);
}

const isSelected = id =>
    selectedIds.value.includes(Number(id));

function toggleQuestion(question) {
    if (isSelected(question.id)) {
        form.questions = form.questions.filter(
            item => Number(item.id) !== Number(question.id)
        );
    } else {
        form.questions.push({ id: question.id });
    }

    form.clearErrors('questions');
}

const commonValid = computed(() =>
    !!form.subject_id &&
    !!form.title.trim() &&
    Number.isInteger(Number(form.duration_minutes)) &&
    Number(form.duration_minutes) >= 1 &&
    Number(form.duration_minutes) <= 300
);

const canSubmit = computed(() => {
    if (form.processing || !commonValid.value) return false;

    if (mode.value === 'manual') {
        return selectedCount.value > 0;
    }

    return matrixTotal.value > 0 &&
        matrixTotal.value <= 100 &&
        Number(form.variant_count) >= 2 &&
        Number(form.variant_count) <= 10;
});

function submit() {
    form.clearErrors();

    if (!form.subject_id) {
        form.setError('subject_id', 'Vui lòng chọn môn học.');
        return;
    }

    if (!form.title.trim()) {
        form.setError('title', 'Vui lòng nhập tên đề thi.');
        return;
    }

    if (
        !Number.isInteger(Number(form.duration_minutes)) ||
        Number(form.duration_minutes) < 1 ||
        Number(form.duration_minutes) > 300
    ) {
        form.setError(
            'duration_minutes',
            'Thời gian làm bài phải từ 1 đến 300 phút.'
        );
        return;
    }

    if (mode.value === 'manual' && selectedCount.value === 0) {
        form.setError('questions', 'Vui lòng chọn ít nhất một câu hỏi.');
        return;
    }

    if (mode.value === 'matrix' && matrixTotal.value === 0) {
        form.setError('matrix', 'Vui lòng chọn số câu trong ma trận.');
        return;
    }

    if (mode.value === 'matrix' && matrixTotal.value > 100) {
        form.setError('matrix', 'Mỗi mã đề không được vượt quá 100 câu.');
        return;
    }

    form.generation_mode = mode.value;

    form.post(route('teacher.exams.store'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Tạo đề thi - EduExam" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Header -->
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-sm font-semibold text-violet-500">
                            EDUExam / QUẢN LÝ ĐỀ THI
                        </p>
                        <h1 class="mt-2 text-3xl font-extrabold text-slate-800">
                            Tạo đề thi mới
                        </h1>
                        <p class="mt-1 text-sm text-slate-500">
                            Tạo đề thủ công hoặc tự động sinh nhiều mã đề theo ma trận.
                        </p>
                    </div>

                    <Link
                        :href="route('teacher.exams.index')"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                    >
                        ← Quay lại danh sách
                    </Link>
                </div>

                <!-- Mode selection -->
                <section class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7">
                    <h2 class="text-lg font-bold text-slate-800">
                        1. Chọn phương thức tạo đề
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Chọn cách thức phù hợp với nhu cầu tổ chức bài kiểm tra.
                    </p>

                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        <button
                            type="button"
                            @click="mode = 'manual'"
                            class="rounded-2xl border-2 p-5 text-left transition"
                            :class="mode === 'manual'
                                ? 'border-sky-400 bg-sky-50 ring-2 ring-sky-100'
                                : 'border-slate-100 bg-white hover:border-sky-200'"
                        >
                            <div class="flex items-center gap-3">
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-2xl">
                                    📝
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-800">
                                        Tạo đề thủ công
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        Giảng viên tự chọn từng câu hỏi.
                                    </p>
                                </div>
                            </div>
                            <p class="mt-4 text-sm leading-6 text-slate-600">
                                Phù hợp khi cần kiểm soát chính xác nội dung và thứ tự câu hỏi.
                            </p>
                        </button>

                        <button
                            type="button"
                            @click="mode = 'matrix'"
                            class="rounded-2xl border-2 p-5 text-left transition"
                            :class="mode === 'matrix'
                                ? 'border-violet-400 bg-violet-50 ring-2 ring-violet-100'
                                : 'border-slate-100 bg-white hover:border-violet-200'"
                        >
                            <div class="flex items-center gap-3">
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-100 text-2xl">
                                    🎲
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-800">
                                        Tạo đề theo ma trận
                                    </h3>
                                    <p class="text-xs text-slate-500">
                                        Tự động chọn câu hỏi và sinh nhiều mã đề.
                                    </p>
                                </div>
                            </div>
                            <p class="mt-4 text-sm leading-6 text-slate-600">
                                Phân bổ câu hỏi theo chương và mức độ nhận thức Bloom.
                            </p>
                        </button>
                    </div>
                </section>

                <!-- Basic information -->
                <section class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7">
                    <h2 class="text-lg font-bold text-slate-800">
                        2. Thông tin đề thi
                    </h2>

                    <div class="mt-5 grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Môn học <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.subject_id"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-sky-400 focus:ring-sky-200"
                            >
                                <option value="">-- Chọn môn học --</option>
                                <option
                                    v-for="subject in subjects"
                                    :key="subject.id"
                                    :value="subject.id"
                                >
                                    {{ subject.name }} ({{ subject.code }})
                                </option>
                            </select>
                            <p v-if="form.errors.subject_id" class="mt-1 text-sm text-rose-500">
                                {{ form.errors.subject_id }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Thời gian làm bài (phút) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model.number="form.duration_minutes"
                                type="number"
                                min="1"
                                max="300"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-sky-400 focus:ring-sky-200"
                            />
                            <p v-if="form.errors.duration_minutes" class="mt-1 text-sm text-rose-500">
                                {{ form.errors.duration_minutes }}
                            </p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Tên đề thi <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.title"
                                type="text"
                                maxlength="255"
                                placeholder="Ví dụ: Kiểm tra giữa kỳ - Cơ sở dữ liệu"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-sky-400 focus:ring-sky-200"
                            />
                            <p v-if="form.errors.title" class="mt-1 text-sm text-rose-500">
                                {{ form.errors.title }}
                            </p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Mô tả đề thi
                            </label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                maxlength="2000"
                                placeholder="Nhập mô tả hoặc hướng dẫn làm bài..."
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-sky-400 focus:ring-sky-200"
                            />
                            <p v-if="form.errors.description" class="mt-1 text-sm text-rose-500">
                                {{ form.errors.description }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Manual mode -->
                <section
                    v-if="mode === 'manual'"
                    class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7"
                >
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="text-lg font-bold text-slate-800">
                                3. Chọn câu hỏi
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Chọn câu hỏi từ ngân hàng câu hỏi của môn học.
                            </p>
                        </div>

                        <div class="rounded-xl bg-sky-50 px-4 py-3 text-sm">
                            <span class="text-slate-500">Đã chọn:</span>
                            <strong class="ml-1 text-sky-700">
                                {{ selectedCount }} câu
                            </strong>
                            <span class="mx-2 text-slate-300">|</span>
                            <span class="text-slate-500">Tổng điểm:</span>
                            <strong class="ml-1 text-sky-700">
                                {{ totalScore.toFixed(2) }}
                            </strong>
                        </div>
                    </div>

                    <div
                        v-if="!form.subject_id"
                        class="mt-5 rounded-2xl bg-amber-50 p-5 text-sm text-amber-700"
                    >
                        Vui lòng chọn môn học trước khi chọn câu hỏi.
                    </div>

                    <template v-else>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Tìm nội dung câu hỏi..."
                                class="rounded-xl border-slate-200 text-sm"
                            />

                            <select v-model="selectedChapter" class="rounded-xl border-slate-200 text-sm">
                                <option value="">Tất cả chương</option>
                                <option v-for="chapter in chapters" :key="chapter" :value="chapter">
                                    {{ chapter }}
                                </option>
                            </select>

                            <select v-model="selectedBloom" class="rounded-xl border-slate-200 text-sm">
                                <option value="">Tất cả mức Bloom</option>
                                <option v-for="level in bloomNames" :key="level" :value="level">
                                    {{ level }}
                                </option>
                            </select>

                            <select v-model="selectedType" class="rounded-xl border-slate-200 text-sm">
                                <option value="">Tất cả dạng câu hỏi</option>
                                <option value="single_choice">Một đáp án</option>
                                <option value="multiple_choice">Nhiều đáp án</option>
                            </select>
                        </div>

                        <div class="mt-4 space-y-3">
                            <div
                                v-for="question in filteredQuestions"
                                :key="question.id"
                                class="rounded-2xl border p-4 transition"
                                :class="isSelected(question.id)
                                    ? 'border-sky-300 bg-sky-50/70'
                                    : 'border-slate-100 hover:border-sky-200'"
                            >
                                <div class="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        :checked="isSelected(question.id)"
                                        @change="toggleQuestion(question)"
                                        class="mt-1 h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-400"
                                    />

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            <span class="rounded-full bg-violet-100 px-2.5 py-1 font-medium text-violet-700">
                                                {{ question.chapter?.name || 'Chưa có chương' }}
                                            </span>
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 font-medium text-amber-700">
                                                {{ question.bloom_level?.name || 'Chưa có Bloom' }}
                                            </span>
                                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">
                                                {{ question.type === 'multiple_choice' ? 'Nhiều đáp án' : 'Một đáp án' }}
                                            </span>
                                        </div>

                                        <p class="mt-3 whitespace-pre-line text-sm font-medium leading-6 text-slate-800">
                                            {{ question.content }}
                                        </p>

                                        <div
                                            v-if="question.options?.length"
                                            class="mt-3 grid gap-2 sm:grid-cols-2"
                                        >
                                            <div
                                                v-for="(option, index) in question.options"
                                                :key="option.id"
                                                class="rounded-lg bg-white px-3 py-2 text-xs text-slate-600"
                                            >
                                                {{ String.fromCharCode(65 + index) }}.
                                                {{ option.content }}
                                            </div>
                                        </div>

                                        <p
                                            v-if="isSelected(question.id)"
                                            class="mt-3 text-xs font-semibold text-sky-700"
                                        >
                                            Điểm câu hỏi: {{ formatQuestionScore(question.id) }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="filteredQuestions.length === 0"
                                class="rounded-2xl bg-slate-50 p-8 text-center text-sm text-slate-500"
                            >
                                Không tìm thấy câu hỏi phù hợp.
                            </div>
                        </div>
                    </template>

                    <p v-if="form.errors.questions" class="mt-3 text-sm text-rose-500">
                        {{ form.errors.questions }}
                    </p>
                </section>

                <!-- Matrix mode -->
                <section
                    v-else
                    class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7"
                >
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">
                            3. Thiết lập ma trận đề thi
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Nhập số câu hỏi cần lấy tại từng giao điểm giữa chương và mức độ Bloom.
                        </p>
                    </div>

                    <div
                        v-if="!form.subject_id"
                        class="mt-5 rounded-2xl bg-amber-50 p-5 text-sm text-amber-700"
                    >
                        Vui lòng chọn môn học để hiển thị ma trận.
                    </div>

                    <template v-else>
                        <div class="mt-5 overflow-x-auto rounded-2xl border border-slate-100">
                            <table class="min-w-full border-collapse text-sm">
                                <thead>
                                    <tr class="bg-violet-50">
                                        <th class="min-w-48 border-b border-r border-violet-100 px-4 py-4 text-left font-bold text-slate-700">
                                            Chương
                                        </th>
                                        <th
                                            v-for="level in subjectBloomLevels"
                                            :key="level.id"
                                            class="min-w-28 border-b border-r border-violet-100 px-3 py-4 text-center font-bold text-violet-800"
                                        >
                                            {{ level.name }}
                                            <span class="mt-1 block text-xs font-normal text-slate-500">
                                                Mức {{ level.level }}
                                            </span>
                                        </th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr
                                        v-for="chapter in matrixRows"
                                        :key="chapter.id"
                                        class="hover:bg-slate-50"
                                    >
                                        <td class="border-b border-r border-slate-100 px-4 py-4 font-semibold text-slate-700">
                                            {{ chapter.name }}
                                        </td>

                                        <td
                                            v-for="cell in chapter.counts"
                                            :key="cell.id"
                                            class="border-b border-r border-slate-100 px-3 py-3 text-center"
                                        >
                                            <input
                                                type="number"
                                                min="0"
                                                :max="cell.count"
                                                :value="cell.selected"
                                                @input="setMatrixCount(chapter.id, cell.id, $event.target.value)"
                                                class="w-20 rounded-lg border-slate-200 text-center text-sm focus:border-violet-400 focus:ring-violet-200"
                                                :class="cell.count === 0 ? 'bg-slate-100 text-slate-400' : 'bg-white'"
                                                :disabled="cell.count === 0"
                                            />
                                            <p class="mt-1 text-xs text-slate-400">
                                                Có {{ cell.count }} câu
                                            </p>
                                        </td>
                                    </tr>

                                    <tr v-if="matrixRows.length === 0">
                                        <td
                                            :colspan="Math.max(subjectBloomLevels.length + 1, 1)"
                                            class="px-4 py-8 text-center text-slate-500"
                                        >
                                            Môn học chưa có chương hoạt động.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            Số câu khả dụng được thống kê từ ngân hàng câu hỏi đang hoạt động.
                            Khi tạo đề, hệ thống sẽ kiểm tra lại các câu hỏi có phương án hợp lệ.
                        </p>

                        <p v-if="form.errors.matrix" class="mt-2 text-sm text-rose-500">
                            {{ form.errors.matrix }}
                        </p>

                        <div class="mt-5 grid gap-4 sm:grid-cols-3">
                            <div class="rounded-2xl bg-violet-50 p-4">
                                <p class="text-xs font-medium text-violet-600">
                                    Tổng số câu mỗi mã đề
                                </p>
                                <p class="mt-1 text-2xl font-extrabold text-violet-800">
                                    {{ matrixTotal }}
                                </p>
                            </div>

                            <div class="rounded-2xl bg-sky-50 p-4">
                                <p class="text-xs font-medium text-sky-600">
                                    Tổng điểm mỗi mã đề
                                </p>
                                <p class="mt-1 text-2xl font-extrabold text-sky-800">
                                    {{ matrixTotal > 0 ? '10.00' : '0.00' }}
                                </p>
                            </div>

                            <div class="rounded-2xl bg-emerald-50 p-4">
                                <p class="text-xs font-medium text-emerald-600">
                                    Số mã đề
                                </p>
                                <p class="mt-1 text-2xl font-extrabold text-emerald-800">
                                    {{ form.variant_count }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 max-w-sm">
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Số lượng mã đề cần tạo
                            </label>
                            <select
                                v-model.number="form.variant_count"
                                class="w-full rounded-xl border-slate-200 text-sm shadow-sm focus:border-violet-400 focus:ring-violet-200"
                            >
                                <option v-for="number in 9" :key="number" :value="number + 1">
                                    {{ number + 1 }} mã đề
                                </option>
                            </select>
                            <p class="mt-1 text-xs text-slate-500">
                                Hệ thống tạo mã đề A, B, C... với thứ tự câu hỏi và phương án được xáo trộn độc lập.
                            </p>
                        </div>

                        <div class="mt-5 rounded-2xl border border-violet-100 bg-violet-50/70 p-4">
                            <p class="text-sm font-semibold text-violet-800">
                                Cách hệ thống sinh mã đề
                            </p>
                            <ul class="mt-2 list-inside list-disc space-y-1 text-sm leading-6 text-slate-600">
                                <li>Mỗi mã đề có cùng số câu theo từng ô ma trận.</li>
                                <li>Câu hỏi được ưu tiên phân bổ để hạn chế trùng lặp giữa các mã đề.</li>
                                <li>Nếu ngân hàng câu hỏi không đủ, các mã đề có thể dùng chung một số câu hỏi.</li>
                                <li>Thứ tự câu hỏi và phương án trả lời được xáo trộn riêng cho từng mã đề.</li>
                                <li>Tổng điểm mỗi mã đề là 10 điểm.</li>
                            </ul>
                        </div>
                    </template>
                </section>

                <!-- Submit -->
                <section class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-7">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="font-bold text-slate-800">
                                Hoàn tất tạo đề thi
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Đề thi sẽ được lưu ở trạng thái nháp để bạn kiểm tra trước khi xuất bản.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="!canSubmit"
                            class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-violet-500 to-sky-500 px-7 py-3 font-semibold text-white shadow-lg shadow-violet-100 transition hover:from-violet-600 hover:to-sky-600 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span v-if="form.processing">
                                Đang tạo đề...
                            </span>
                            <span v-else>
                                {{ mode === 'matrix' ? '🎲 Tạo các mã đề' : '✨ Tạo đề thi' }}
                            </span>
                        </button>
                    </div>
                </section>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
