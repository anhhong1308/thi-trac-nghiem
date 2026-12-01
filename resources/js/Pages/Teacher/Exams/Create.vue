
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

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

watch(() => form.subject_id, () => {
    form.questions = [];

    search.value = '';
    selectedChapter.value = '';
    selectedBloom.value = '';
    selectedType.value = '';

    form.clearErrors();
});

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

        return matchesSubject && matchesSearch &&
            matchesChapter && matchesBloom && matchesType;
    });
});

const selectedIds = computed(() =>
    form.questions.map(question => Number(question.id))
);

const selectedCount = computed(() => form.questions.length);

// Tổng điểm cố định là 10 nếu đã chọn ít nhất một câu.
const totalScore = computed(() =>
    selectedCount.value > 0 ? 10 : 0
);

// Tính điểm từng câu theo số lượng câu đã chọn.
// Sử dụng đơn vị 0.000001 để tránh sai số làm tròn.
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

const isSelected = (id) =>
    selectedIds.value.includes(Number(id));

const canSubmit = computed(() =>
    !form.processing &&
    !!form.subject_id &&
    !!form.title.trim() &&
    Number.isInteger(Number(form.duration_minutes)) &&
    Number(form.duration_minutes) >= 1 &&
    Number(form.duration_minutes) <= 300 &&
    selectedCount.value > 0
);

function toggleQuestion(question) {
    if (isSelected(question.id)) {
        form.questions = form.questions.filter(
            item => Number(item.id) !== Number(question.id)
        );
    } else {
        // Chỉ gửi ID câu hỏi. Điểm do server tự tính.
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

    form.post(route('teacher.exams.store'), {
        preserveScroll: true,
    });
}
</script>
