
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    subjects: {
        type: Array,
        default: () => [],
    },
    questions: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    subject_id: '',
    title: '',
    description: '',
    duration_minutes: 60,
    questions: [],
});

const search = ref('');
const selectedChapter = ref('');
const selectedBloom = ref('');
const selectedType = ref('');

const chapters = computed(() => {
    if (!form.subject_id) return [];

    const names = props.questions
        .filter(q => String(q.subject_id) === String(form.subject_id))
        .map(q => q.chapter?.name)
        .filter(Boolean);

    return [...new Set(names)];
});

const bloomLevels = computed(() => {
    if (!form.subject_id) return [];

    const names = props.questions
        .filter(q => String(q.subject_id) === String(form.subject_id))
        .map(q => q.bloom_level?.name)
        .filter(Boolean);

    return [...new Set(names)];
});

const filteredQuestions = computed(() => {
    return props.questions.filter(question => {
        const matchesSubject =
            String(question.subject_id) === String(form.subject_id);

        const matchesSearch =
            !search.value ||
            question.content.toLowerCase().includes(search.value.toLowerCase());

        const matchesChapter =
            !selectedChapter.value ||
            question.chapter?.name === selectedChapter.value;

        const matchesBloom =
            !selectedBloom.value ||
            question.bloom_level?.name === selectedBloom.value;

        const matchesType =
            !selectedType.value ||
            question.type === selectedType.value;

        return matchesSubject && matchesSearch &&
            matchesChapter && matchesBloom && matchesType;
    });
});

const selectedIds = computed(() =>
    form.questions.map(question => Number(question.id))
);

const totalScore = computed(() =>
    form.questions.reduce((sum, question) => sum + Number(question.score || 0), 0)
);

const selectedCount = computed(() => form.questions.length);

const isSelected = (id) =>
    selectedIds.value.includes(Number(id));

function toggleQuestion(question) {
    if (isSelected(question.id)) {
        form.questions = form.questions.filter(
            item => Number(item.id) !== Number(question.id)
        );
        return;
    }

    form.questions.push({
        id: question.id,
        score: 1,
    });
}

function getQuestionScore(id) {
    return form.questions.find(
        item => Number(item.id) === Number(id)
    )?.score ?? 1;
}

function updateScore(id, value) {
    const selected = form.questions.find(
        item => Number(item.id) === Number(id)
    );

    if (selected) {
        selected.score = value;
    }
}

function submit() {
    form.post(route('teacher.exams.store'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Tạo đề thi mới" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <p class="text-sm font-medium text-violet-500">
                    Không gian giảng viên
                </p>
                <h2 class="mt-1 text-2xl font-bold text-slate-800">
                    Tạo đề thi mới
                </h2>
            </div>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- Tiêu đề -->
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 class="text-3xl font-extrabold text-slate-800">
                            ✨ Thiết kế đề thi
                        </h1>
                        <p class="mt-2 text-sm text-slate-500">
                            Chọn câu hỏi từ ngân hàng để xây dựng đề thi của bạn.
                        </p>
                    </div>

                    <Link
                        :href="route('teacher.exams.index')"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        ← Quay lại danh sách
                    </Link>
                </div>

                <!-- Thông tin đề thi -->
                <section class="rounded-3xl border border-sky-100 bg-white p-6 shadow-sm">
                    <div class="mb-6 flex items-center gap-3">
                        <div class="rounded-2xl bg-sky-100 p-3 text-xl">📋</div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-800">
                                Thông tin đề thi
                            </h2>
                            <p class="text-sm text-slate-500">
                                Thiết lập thông tin cơ bản cho đề thi.
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Tên đề thi <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.title"
                                type="text"
                                maxlength="255"
                                placeholder="Ví dụ: Đề kiểm tra giữa kỳ môn Cơ sở dữ liệu"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                            />
                            <p v-if="form.errors.title" class="mt-1 text-sm text-rose-500">
                                {{ form.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">
                                Môn học <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.subject_id"
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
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
                                Thời gian làm bài (phút)
                            </label>
                            <input
                                v-model.number="form.duration_minutes"
                                type="number"
                                min="1"
                                max="300"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                            />
                            <p v-if="form.errors.duration_minutes" class="mt-1 text-sm text-rose-500">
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
                                placeholder="Nhập mô tả hoặc hướng dẫn làm bài..."
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                            ></textarea>
                        </div>
                    </div>
                </section>

                <!-- Thống kê lựa chọn -->
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                    <div class="rounded-2xl border border-violet-100 bg-violet-50 p-5">
                        <p class="text-sm font-medium text-violet-600">Câu đã chọn</p>
                        <p class="mt-2 text-3xl font-extrabold text-violet-800">
                            {{ selectedCount }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
                        <p class="text-sm font-medium text-emerald-600">Tổng điểm</p>
                        <p class="mt-2 text-3xl font-extrabold text-emerald-800">
                            {{ totalScore.toFixed(2) }}
                        </p>
                    </div>

                    <div class="col-span-2 rounded-2xl border border-orange-100 bg-orange-50 p-5 md:col-span-1">
                        <p class="text-sm font-medium text-orange-600">Trạng thái sau khi lưu</p>
                        <p class="mt-2 text-xl font-extrabold text-orange-800">
                            Bản nháp
                        </p>
                    </div>
                </div>

                <!-- Ngân hàng câu hỏi -->
                <section class="overflow-hidden rounded-3xl border border-violet-100 bg-white shadow-sm">
                    <div class="border-b border-slate-100 p-6">
                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                            <div>
                                <h2 class="text-lg font-bold text-slate-800">
                                    🏦 Ngân hàng câu hỏi
                                </h2>
                                <p class="mt-1 text-sm text-slate-500">
                                    Chọn câu hỏi muốn đưa vào đề thi.
                                </p>
                            </div>

                            <span class="rounded-full bg-violet-100 px-4 py-2 text-sm font-semibold text-violet-700">
                                {{ filteredQuestions.length }} câu hỏi phù hợp
                            </span>
                        </div>

                        <div class="mt-5 grid gap-3 md:grid-cols-2 lg:grid-cols-4">
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Tìm nội dung câu hỏi..."
                                class="rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-violet-400"
                            />

                            <select
                                v-model="selectedChapter"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-violet-400"
                            >
                                <option value="">Tất cả chương</option>
                                <option v-for="chapter in chapters" :key="chapter" :value="chapter">
                                    {{ chapter }}
                                </option>
                            </select>

                            <select
                                v-model="selectedBloom"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-violet-400"
                            >
                                <option value="">Tất cả mức độ Bloom</option>
                                <option v-for="level in bloomLevels" :key="level" :value="level">
                                    {{ level }}
                                </option>
                            </select>

                            <select
                                v-model="selectedType"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-violet-400"
                            >
                                <option value="">Tất cả dạng câu hỏi</option>
                                <option value="single_choice">Một đáp án đúng</option>
                                <option value="multiple_choice">Nhiều đáp án đúng</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="!form.subject_id" class="p-12 text-center">
                        <div class="text-5xl">📚</div>
                        <p class="mt-4 font-semibold text-slate-700">
                            Vui lòng chọn môn học trước
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            Ngân hàng câu hỏi sẽ hiển thị sau khi bạn chọn môn học.
                        </p>
                    </div>

                    <div v-else-if="filteredQuestions.length === 0" class="p-12 text-center">
                        <div class="text-5xl">🔎</div>
                        <p class="mt-4 font-semibold text-slate-700">
                            Không tìm thấy câu hỏi phù hợp
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            Hãy thử thay đổi bộ lọc hoặc bổ sung câu hỏi vào ngân hàng.
                        </p>
                    </div>

                    <div v-else class="divide-y divide-slate-100">
                        <div
                            v-for="(question, index) in filteredQuestions"
                            :key="question.id"
                            class="p-5 transition hover:bg-violet-50/40"
                        >
                            <div class="flex items-start gap-4">
                                <input
                                    type="checkbox"
                                    :checked="isSelected(question.id)"
                                    @change="toggleQuestion(question)"
                                    class="mt-1 h-5 w-5 rounded border-slate-300 text-violet-600 focus:ring-violet-500"
                                />

                                <div class="min-w-0 flex-1">
                                    <div class="mb-2 flex flex-wrap items-center gap-2">
                                        <span class="rounded-lg bg-sky-100 px-2.5 py-1 text-xs font-semibold text-sky-700">
                                            Câu {{ index + 1 }}
                                        </span>

                                        <span class="rounded-lg bg-violet-100 px-2.5 py-1 text-xs font-semibold text-violet-700">
                                            {{ question.chapter?.name ?? 'Chưa phân chương' }}
                                        </span>

                                        <span class="rounded-lg bg-orange-100 px-2.5 py-1 text-xs font-semibold text-orange-700">
                                            {{ question.bloom_level?.name ?? 'Chưa phân mức độ' }}
                                        </span>

                                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                            {{ question.type === 'multiple_choice' ? 'Nhiều đáp án' : 'Một đáp án' }}
                                        </span>
                                    </div>

                                    <p class="whitespace-pre-line font-semibold text-slate-800">
                                        {{ question.content }}
                                    </p>

                                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                        <div
                                            v-for="(option, optionIndex) in question.options"
                                            :key="option.id"
                                            class="rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-sm text-slate-600"
                                        >
                                            <span class="mr-2 font-bold text-violet-500">
                                                {{ String.fromCharCode(65 + optionIndex) }}.
                                            </span>
                                            {{ option.content }}
                                        </div>
                                    </div>

                                    <div
                                        v-if="isSelected(question.id)"
                                        class="mt-4 flex flex-wrap items-center gap-3"
                                    >
                                        <label class="text-sm font-semibold text-slate-600">
                                            Điểm câu hỏi:
                                        </label>

                                        <input
                                            type="number"
                                            min="0.01"
                                            max="100"
                                            step="0.01"
                                            :value="getQuestionScore(question.id)"
                                            @input="updateScore(question.id, $event.target.value)"
                                            class="w-28 rounded-xl border border-violet-200 px-3 py-2 text-sm outline-none focus:border-violet-400"
                                        />

                                        <span class="text-xs font-medium text-emerald-600">
                                            ✓ Đã chọn
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="form.errors.questions" class="border-t border-rose-100 bg-rose-50 px-6 py-3 text-sm text-rose-600">
                        {{ form.errors.questions }}
                    </div>
                </section>

                <!-- Nút lưu -->
                <div class="flex flex-col-reverse justify-between gap-3 rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
                    <p class="text-sm text-slate-500">
                        Đề thi sẽ được lưu ở trạng thái bản nháp.
                    </p>

                    <button
                        type="button"
                        @click="submit"
                        :disabled="form.processing"
                        class="rounded-2xl bg-gradient-to-r from-violet-500 to-indigo-500 px-8 py-3.5 font-bold text-white shadow-lg shadow-violet-200 transition hover:-translate-y-0.5 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ form.processing ? 'Đang lưu...' : '💾 Lưu đề thi' }}
                    </button>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
