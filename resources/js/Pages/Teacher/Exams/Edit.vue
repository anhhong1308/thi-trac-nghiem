
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    exam: {
        type: Object,
        required: true,
    },
    subjects: {
        type: Array,
        default: () => [],
    },
    questions: {
        type: Array,
        default: () => [],
    },
    selectedQuestions: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    subject_id: props.exam.subject_id,
    title: props.exam.title,
    description: props.exam.description || '',
    duration_minutes: props.exam.duration_minutes,
    questions: props.selectedQuestions.map(item => ({
        id: item.id,
    })),
});

const search = ref('');

const selectedIds = computed(() =>
    form.questions.map(item => Number(item.id))
);

const selectedCount = computed(() => form.questions.length);

const totalScore = computed(() =>
    selectedCount.value > 0 ? 10 : 0
);

const filteredQuestions = computed(() => {
    return props.questions.filter(question => {
        const matchesSubject =
            Number(question.subject_id) === Number(form.subject_id);

        const keyword = search.value.trim().toLowerCase();

        const matchesSearch = !keyword ||
            question.content?.toLowerCase().includes(keyword) ||
            question.chapter?.name?.toLowerCase().includes(keyword) ||
            question.bloom_level?.name?.toLowerCase().includes(keyword);

        return matchesSubject && matchesSearch;
    });
});

const isSelected = (id) =>
    selectedIds.value.includes(Number(id));

// Tự chia đều 10 điểm cho số câu đã chọn.
// Câu cuối nhận phần dư để tổng điểm chính xác 10.
function getQuestionScore(id) {
    const index = form.questions.findIndex(
        item => Number(item.id) === Number(id)
    );

    if (index === -1 || selectedCount.value === 0) {
        return 0;
    }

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

function toggleQuestion(question) {
    if (isSelected(question.id)) {
        form.questions = form.questions.filter(
            item => Number(item.id) !== Number(question.id)
        );
    } else {
        form.questions.push({
            id: question.id,
        });
    }

    form.clearErrors();
}

function submit() {
    if (!form.subject_id) {
        form.setError('subject_id', 'Vui lòng chọn môn học.');
        return;
    }

    if (!form.title.trim()) {
        form.setError('title', 'Vui lòng nhập tên đề thi.');
        return;
    }

    if (selectedCount.value === 0) {
        form.setError('questions', 'Vui lòng chọn ít nhất một câu hỏi.');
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

    form.clearErrors();

    form.put(route('teacher.exams.update', props.exam.id), {
        preserveScroll: true,
    });
}

watch(
    () => form.subject_id,
    (newSubjectId, oldSubjectId) => {
        if (
            Number(newSubjectId) !== Number(oldSubjectId) &&
            form.questions.length > 0
        ) {
            form.questions = [];
            form.clearErrors();
        }
    }
);
</script>

<template>
    <Head :title="`Chỉnh sửa - ${exam.title}`" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">

                <!-- Header -->
                <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-violet-600">
                            QUẢN LÝ ĐỀ THI
                        </p>

                        <h1 class="mt-1 text-3xl font-bold text-slate-800">
                            Chỉnh sửa đề thi
                        </h1>

                        <p class="mt-2 text-sm text-slate-500">
                            Cập nhật thông tin và danh sách câu hỏi của đề thi.
                        </p>
                    </div>

                    <Link
                        :href="route('teacher.exams.index')"
                        class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        Quay lại
                    </Link>
                </div>

                <!-- Basic information -->
                <div class="mb-6 rounded-2xl border border-sky-100 bg-white p-6 shadow-sm">
                    <h2 class="mb-5 text-xl font-bold text-slate-800">
                        Thông tin đề thi
                    </h2>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Tên đề thi <span class="text-rose-500">*</span>
                            </label>

                            <input
                                v-model="form.title"
                                type="text"
                                maxlength="255"
                                placeholder="Nhập tên đề thi"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100"
                            />

                            <p v-if="form.errors.title" class="mt-1 text-sm text-rose-600">
                                {{ form.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Môn học <span class="text-rose-500">*</span>
                            </label>

                            <select
                                v-model="form.subject_id"
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100"
                            >
                                <option value="" disabled>
                                    Chọn môn học
                                </option>

                                <option
                                    v-for="subject in subjects"
                                    :key="subject.id"
                                    :value="subject.id"
                                >
                                    {{ subject.name }} ({{ subject.code }})
                                </option>
                            </select>

                            <p v-if="form.errors.subject_id" class="mt-1 text-sm text-rose-600">
                                {{ form.errors.subject_id }}
                            </p>

                            <p class="mt-1 text-xs text-slate-400">
                                Khi đổi môn học, các câu hỏi đã chọn sẽ được bỏ chọn.
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Thời gian làm bài (phút)
                            </label>

                            <input
                                v-model.number="form.duration_minutes"
                                type="number"
                                min="1"
                                max="300"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100"
                            />

                            <p v-if="form.errors.duration_minutes" class="mt-1 text-sm text-rose-600">
                                {{ form.errors.duration_minutes }}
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
                                placeholder="Nhập mô tả đề thi..."
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100"
                            />

                            <p v-if="form.errors.description" class="mt-1 text-sm text-rose-600">
                                {{ form.errors.description }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Question selection -->
                <div class="rounded-2xl border border-violet-100 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-bold text-slate-800">
                                Ngân hàng câu hỏi
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Chọn câu hỏi. Hệ thống tự phân bổ 10 điểm cho toàn bộ đề thi.
                            </p>
                        </div>

                        <div class="rounded-xl bg-violet-50 px-4 py-3">
                            <p class="text-xs text-violet-600">
                                Đã chọn
                            </p>
                            <p class="text-xl font-bold text-violet-800">
                                {{ selectedCount }} câu
                            </p>
                        </div>
                    </div>

                    <!-- Search -->
                    <div class="mb-5">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Tìm câu hỏi, chương hoặc mức độ Bloom..."
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none transition focus:border-violet-400 focus:ring-2 focus:ring-violet-100"
                        />
                    </div>

                    <div
                        v-if="filteredQuestions.length === 0"
                        class="rounded-xl bg-slate-50 p-8 text-center text-slate-500"
                    >
                        Không có câu hỏi phù hợp với môn học đã chọn.
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="question in filteredQuestions"
                            :key="question.id"
                            class="rounded-xl border p-4 transition"
                            :class="isSelected(question.id)
                                ? 'border-violet-300 bg-violet-50/50'
                                : 'border-slate-200 hover:border-sky-200'"
                        >
                            <div class="flex items-start gap-3">
                                <input
                                    type="checkbox"
                                    :checked="isSelected(question.id)"
                                    @change="toggleQuestion(question)"
                                    class="mt-1 h-5 w-5 rounded border-slate-300 text-violet-600 focus:ring-violet-500"
                                />

                                <div class="min-w-0 flex-1">
                                    <p class="font-medium leading-7 text-slate-800">
                                        {{ question.content }}
                                    </p>

                                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                                        <span
                                            v-if="question.chapter"
                                            class="rounded-full bg-orange-50 px-3 py-1 text-orange-700"
                                        >
                                            {{ question.chapter.name }}
                                        </span>

                                        <span
                                            v-if="question.bloom_level"
                                            class="rounded-full bg-violet-50 px-3 py-1 text-violet-700"
                                        >
                                            {{ question.bloom_level.name }}
                                        </span>

                                        <span class="rounded-full bg-sky-50 px-3 py-1 text-sky-700">
                                            {{ question.type === 'multiple_choice' ? 'Nhiều đáp án' : 'Một đáp án' }}
                                        </span>
                                    </div>

                                    <div
                                        v-if="question.options?.length"
                                        class="mt-3 grid gap-2 sm:grid-cols-2"
                                    >
                                        <div
                                            v-for="(option, index) in question.options"
                                            :key="option.id"
                                            class="rounded-lg bg-white px-3 py-2 text-sm text-slate-600"
                                        >
                                            <span class="font-semibold">
                                                {{ String.fromCharCode(65 + index) }}.
                                            </span>
                                            {{ option.content }}
                                        </div>
                                    </div>

                                    <!-- Automatic score -->
                                    <div
                                        v-if="isSelected(question.id)"
                                        class="mt-4 flex flex-wrap items-center gap-3"
                                    >
                                        <span class="text-sm font-semibold text-slate-600">
                                            Điểm câu hỏi:
                                        </span>

                                        <span class="rounded-lg border border-violet-200 bg-violet-50 px-3 py-2 text-sm font-bold text-violet-700">
                                            {{ formatQuestionScore(question.id) }} điểm
                                        </span>

                                        <span class="text-xs font-medium text-emerald-600">
                                            ✓ Đã chọn
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p v-if="form.errors.questions" class="mt-3 text-sm text-rose-600">
                        {{ form.errors.questions }}
                    </p>

                    <template
                        v-for="(error, key) in form.errors"
                        :key="key"
                    >
                        <p
                            v-if="key.startsWith('questions.')"
                            class="mt-1 text-sm text-rose-600"
                        >
                            {{ error }}
                        </p>
                    </template>
                </div>

                <!-- Summary and submit -->
                <div class="mt-6 rounded-2xl border border-emerald-100 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-5">
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <p class="text-sm text-slate-500">
                                    Số câu đã chọn
                                </p>
                                <p class="mt-1 text-2xl font-bold text-violet-700">
                                    {{ selectedCount }}
                                </p>
                            </div>

                            <div>
                                <p class="text-sm text-slate-500">
                                    Tổng điểm
                                </p>
                                <p class="mt-1 text-2xl font-bold text-emerald-700">
                                    {{ totalScore.toFixed(2) }} / 10
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing || selectedCount === 0"
                            class="rounded-xl bg-gradient-to-r from-violet-600 to-indigo-600 px-7 py-3 font-semibold text-white shadow-md transition hover:from-violet-700 hover:to-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{ form.processing ? 'Đang lưu...' : 'Lưu thay đổi' }}
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
