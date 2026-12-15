
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    attempt: { type: Object, required: true },
    exam: { type: Object, required: true },
    questions: { type: Array, default: () => [] },
    answers: { type: Array, default: () => [] },
});

// ==================== TRẠNG THÁI ====================

const selectedAnswers = ref({});
const currentIndex = ref(0);
const markedQuestions = ref([]);
const remainingSeconds = ref(0);
const submitting = ref(false);
const showSubmitConfirm = ref(false);

const saveStatuses = ref({});
const saveError = ref('');

const isFullscreen = ref(false);
const hasEnteredFullscreen = ref(false);
const wasTabHidden = ref(false);

const autoSubmitRequested = ref(false);
const autoSubmitSucceeded = ref(false);
const autoSubmitRetrying = ref(false);

let autoSubmitReason = 'tab_hidden';
let timerInterval = null;
let initialClientTime = Date.now();

const saveTimers = {};
const saveQueues = {};

const draftStorageKey =
    `eduexam_attempt_${props.attempt.id}_drafts`;

// ==================== COMPUTED ====================

const currentQuestion = computed(() => {
    return props.questions[currentIndex.value] ?? null;
});

const answeredCount = computed(() => {
    return props.questions.filter(
        (question) => getSelected(question.id).length > 0,
    ).length;
});

const unansweredCount = computed(() => {
    return props.questions.length - answeredCount.value;
});

const progress = computed(() => {
    if (!props.questions.length) return 0;

    return Math.round(
        (answeredCount.value / props.questions.length) * 100,
    );
});

const formattedTime = computed(() => {
    const minutes = Math.floor(remainingSeconds.value / 60);
    const seconds = remainingSeconds.value % 60;

    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
});

const timerIsLow = computed(() => remainingSeconds.value <= 300);

// ==================== HÀM TIỆN ÍCH ====================

function getSelected(questionId) {
    return selectedAnswers.value[questionId] ?? [];
}

function isSelected(questionId, optionId) {
    return getSelected(questionId).some(
        (id) => String(id) === String(optionId),
    );
}

function normalizeOptionIds(ids) {
    return [...ids]
        .map((id) => String(id))
        .sort();
}

function getSaveStatus(questionId) {
    return saveStatuses.value[questionId] ?? 'idle';
}

function saveStatusText(questionId) {
    const labels = {
        idle: '',
        pending: 'Đang chờ lưu...',
        saving: 'Đang lưu đáp án...',
        saved: '✓ Đã lưu đáp án',
        error: '⚠ Lưu thất bại',
    };

    return labels[getSaveStatus(questionId)] ?? '';
}

// ==================== GIÁM SÁT LƯỢT THI ====================

async function sendMonitoringEvent(eventType) {
    try {
        await axios.post(
            route('student.attempts.events.store', props.attempt.id),
            {
                event_type: eventType,
            },
            {
                timeout: 2000,
            },
        );

        return true;
    } catch (error) {
        console.warn(
            'Không thể gửi sự kiện giám sát:',
            eventType,
            error,
        );

        return false;
    }
}

// ==================== THEO DÕI CHUYỂN TAB ====================

async function handleVisibilityChange() {
    if (document.hidden) {
        if (
            wasTabHidden.value ||
            submitting.value ||
            autoSubmitSucceeded.value
        ) {
            return;
        }

        wasTabHidden.value = true;
        autoSubmitRequested.value = true;
        autoSubmitReason = 'tab_hidden';

        // Gửi sự kiện chuyển tab trước khi nộp bài.
        await sendMonitoringEvent('tab_hidden');

        if (!submitting.value && !autoSubmitSucceeded.value) {
            submitExam(true, 'tab_hidden');
        }

        return;
    }

    if (wasTabHidden.value) {
        wasTabHidden.value = false;

        if (!submitting.value && !autoSubmitSucceeded.value) {
            await sendMonitoringEvent('tab_visible');
        }

        // Thử nộp lại nếu lần trước thất bại do mất mạng.
        if (
            autoSubmitRequested.value &&
            !autoSubmitSucceeded.value &&
            !submitting.value
        ) {
            autoSubmitRetrying.value = true;

            submitExam(true, autoSubmitReason);
        }
    }
}

// ==================== TOÀN MÀN HÌNH ====================

function handleFullscreenChange() {
    const currentlyFullscreen = Boolean(
        document.fullscreenElement,
    );

    isFullscreen.value = currentlyFullscreen;

    if (currentlyFullscreen) {
        hasEnteredFullscreen.value = true;
        return;
    }

    if (hasEnteredFullscreen.value && !submitting.value) {
        hasEnteredFullscreen.value = false;
        sendMonitoringEvent('fullscreen_exit');
    }
}

async function toggleFullscreen() {
    try {
        if (!document.fullscreenElement) {
            if (!document.documentElement.requestFullscreen) {
                alert('Trình duyệt không hỗ trợ chế độ toàn màn hình.');
                return;
            }

            await document.documentElement.requestFullscreen();
        } else {
            await document.exitFullscreen();
        }
    } catch (error) {
        console.warn('Không thể thay đổi chế độ toàn màn hình:', error);
    }
}

// ==================== LOCAL STORAGE ====================

function readLocalDrafts() {
    try {
        const drafts = JSON.parse(
            localStorage.getItem(draftStorageKey) || '{}',
        );

        if (
            !drafts ||
            typeof drafts !== 'object' ||
            Array.isArray(drafts)
        ) {
            return {};
        }

        return drafts;
    } catch {
        return {};
    }
}

function writeLocalDraft(questionId) {
    try {
        const drafts = readLocalDrafts();

        drafts[questionId] = [...getSelected(questionId)];

        localStorage.setItem(
            draftStorageKey,
            JSON.stringify(drafts),
        );

        return true;
    } catch {
        return false;
    }
}

function removeLocalDraftIfUnchanged(questionId, savedOptionIds) {
    try {
        const drafts = readLocalDrafts();
        const draft = drafts[questionId];

        if (!Array.isArray(draft)) return;

        const unchanged =
            JSON.stringify(normalizeOptionIds(draft)) ===
            JSON.stringify(normalizeOptionIds(savedOptionIds));

        if (!unchanged) return;

        delete drafts[questionId];

        if (Object.keys(drafts).length === 0) {
            localStorage.removeItem(draftStorageKey);
        } else {
            localStorage.setItem(
                draftStorageKey,
                JSON.stringify(drafts),
            );
        }
    } catch {
        // Bỏ qua lỗi localStorage.
    }
}

function clearLocalDrafts() {
    try {
        localStorage.removeItem(draftStorageKey);
    } catch {
        // Bỏ qua lỗi localStorage.
    }
}

// ==================== TỰ ĐỘNG LƯU ĐÁP ÁN ====================

function scheduleSave(questionId) {
    if (submitting.value) return;

    saveStatuses.value[questionId] = 'pending';
    saveError.value = '';

    if (saveTimers[questionId]) {
        clearTimeout(saveTimers[questionId]);
    }

    saveTimers[questionId] = setTimeout(() => {
        delete saveTimers[questionId];
        persistAnswer(questionId);
    }, 350);
}

async function persistAnswer(questionId, force = false) {
    if (submitting.value && !force) {
        return false;
    }

    const selectedOptionIds = [...getSelected(questionId)];

    saveStatuses.value[questionId] = 'saving';

    const previousRequest =
        saveQueues[questionId] ?? Promise.resolve();

    const request = previousRequest
        .catch(() => {})
        .then(() => {
            return axios.post(
                route('student.attempts.answers.store', props.attempt.id),
                {
                    question_id: questionId,
                    selected_option_ids: selectedOptionIds,
                },
                {
                    timeout: 8000,
                },
            );
        });

    saveQueues[questionId] = request;

    try {
        await request;

        const current = getSelected(questionId);

        const unchanged =
            JSON.stringify(normalizeOptionIds(current)) ===
            JSON.stringify(normalizeOptionIds(selectedOptionIds));

        if (unchanged) {
            saveStatuses.value[questionId] = 'saved';
            saveError.value = '';

            removeLocalDraftIfUnchanged(
                questionId,
                selectedOptionIds,
            );
        }

        return true;
    } catch (error) {
        const current = getSelected(questionId);

        const unchanged =
            JSON.stringify(normalizeOptionIds(current)) ===
            JSON.stringify(normalizeOptionIds(selectedOptionIds));

        if (unchanged) {
            saveStatuses.value[questionId] = 'error';

            saveError.value =
                error.response?.data?.message ||
                'Không thể lưu đáp án. Vui lòng kiểm tra kết nối mạng và thử lại.';
        }

        return false;
    }
}

// ==================== CHỌN ĐÁP ÁN ====================

function chooseOption(question, optionId) {
    if (submitting.value) return;

    const current = [...getSelected(question.id)];

    if (question.type === 'single_choice') {
        selectedAnswers.value[question.id] =
            current.some((id) => String(id) === String(optionId))
                ? []
                : [optionId];
    } else if (
        current.some((id) => String(id) === String(optionId))
    ) {
        selectedAnswers.value[question.id] = current.filter(
            (id) => String(id) !== String(optionId),
        );
    } else {
        selectedAnswers.value[question.id] = [
            ...current,
            optionId,
        ];
    }

    const localSaved = writeLocalDraft(question.id);

    scheduleSave(question.id);

    if (!localSaved) {
        saveError.value =
            'Không thể lưu bản nháp trên trình duyệt. Vui lòng kiểm tra thiết bị.';
    }
}

// ==================== ĐÁNH DẤU VÀ ĐIỀU HƯỚNG ====================

function toggleMark(questionId) {
    if (markedQuestions.value.includes(questionId)) {
        markedQuestions.value = markedQuestions.value.filter(
            (id) => id !== questionId,
        );
    } else {
        markedQuestions.value.push(questionId);
    }
}

function goToQuestion(index) {
    if (index >= 0 && index < props.questions.length) {
        currentIndex.value = index;
    }
}

// ==================== KHÔI PHỤC ĐÁP ÁN ====================

function initializeAnswers() {
    props.answers.forEach((answer) => {
        selectedAnswers.value[answer.question_id] =
            answer.selected_option_ids ?? [];

        saveStatuses.value[answer.question_id] = 'saved';
    });

    props.questions.forEach((question) => {
        if (!selectedAnswers.value[question.id]) {
            selectedAnswers.value[question.id] = [];
        }
    });

    const drafts = readLocalDrafts();

    props.questions.forEach((question) => {
        const questionId = question.id;
        const draft = drafts[questionId];

        if (!Array.isArray(draft)) return;

        const validOptions = new Map(
            (question.options ?? []).map((option) => [
                String(option.id),
                option.id,
            ]),
        );

        const restoredAnswers = draft
            .filter((id) => validOptions.has(String(id)))
            .map((id) => validOptions.get(String(id)));

        const serverAnswers =
            selectedAnswers.value[questionId] ?? [];

        const draftIsDifferent =
            JSON.stringify(normalizeOptionIds(restoredAnswers)) !==
            JSON.stringify(normalizeOptionIds(serverAnswers));

        if (draftIsDifferent) {
            selectedAnswers.value[questionId] = restoredAnswers;
            saveStatuses.value[questionId] = 'pending';

            scheduleSave(questionId);
        } else {
            removeLocalDraftIfUnchanged(
                questionId,
                restoredAnswers,
            );
        }
    });
}

// ==================== ĐỒNG BỘ TRƯỚC KHI NỘP ====================

async function flushPendingSaves() {
    const tasks = [];

    for (const question of props.questions) {
        const questionId = question.id;
        const hasTimer = Boolean(saveTimers[questionId]);
        const status = getSaveStatus(questionId);

        if (hasTimer) {
            clearTimeout(saveTimers[questionId]);
            delete saveTimers[questionId];
        }

        if (
            hasTimer ||
            status === 'pending' ||
            status === 'error'
        ) {
            tasks.push(
                persistAnswer(questionId, true),
            );
        } else if (
            status === 'saving' &&
            saveQueues[questionId]
        ) {
            tasks.push(
                saveQueues[questionId]
                    .then(() => {
                        return getSaveStatus(questionId) === 'saved';
                    })
                    .catch(() => false),
            );
        }
    }

    const results = await Promise.all(tasks);

    return results.every((result) => result === true);
}

// ==================== ĐỒNG HỒ ĐẾM NGƯỢC ====================

function updateCountdown() {
    if (submitting.value || autoSubmitSucceeded.value) return;

    const expiresAt = new Date(
        props.attempt.expires_at,
    ).getTime();

    const serverNow = new Date(
        props.attempt.server_now,
    ).getTime();

    if (
        !Number.isFinite(expiresAt) ||
        !Number.isFinite(serverNow)
    ) {
        remainingSeconds.value = 0;
        return;
    }

    const clientNow = Date.now();

    const estimatedServerNow =
        serverNow + (clientNow - initialClientTime);

    remainingSeconds.value = Math.max(
        0,
        Math.ceil(
            (expiresAt - estimatedServerNow) / 1000,
        ),
    );

    if (remainingSeconds.value <= 0) {
        autoSubmitReason = 'time_expired';
        autoSubmitRequested.value = true;

        submitExam(true, 'time_expired');
    }
}

// ==================== NỘP BÀI ====================

async function submitExam(
    autoSubmit = false,
    submissionReason = 'manual',
) {
    if (submitting.value || autoSubmitSucceeded.value) return;

    if (
        !autoSubmit &&
        !showSubmitConfirm.value
    ) {
        showSubmitConfirm.value = true;
        return;
    }

    submitting.value = true;
    saveError.value = '';

    Object.keys(saveTimers).forEach((questionId) => {
        clearTimeout(saveTimers[questionId]);
        delete saveTimers[questionId];
    });

    const allSaved = await flushPendingSaves();

    // Nộp chủ động: yêu cầu lưu đáp án thành công trước.
    // Tự động nộp: vẫn gửi yêu cầu nộp để không kéo dài lượt thi.
    if (!allSaved && !autoSubmit) {
        submitting.value = false;

        saveError.value =
            'Một số đáp án chưa được lưu. Vui lòng kiểm tra kết nối mạng và thử nộp lại.';

        return;
    }

    router.post(
        route('student.attempts.submit', props.attempt.id),
        {
            submission_reason: submissionReason,
        },
        {
            preserveScroll: true,

            onSuccess: () => {
                autoSubmitSucceeded.value = true;
                autoSubmitRequested.value = false;
                autoSubmitRetrying.value = false;

                clearLocalDrafts();
            },

            onError: (errors) => {
                console.error('Lỗi nộp bài:', errors);

                saveError.value =
                    'Không thể nộp bài lên máy chủ. Đáp án nháp vẫn được giữ trên trình duyệt. Vui lòng kiểm tra mạng.';
            },

            onFinish: () => {
                submitting.value = false;
                showSubmitConfirm.value = false;

                // Giữ lý do để gửi lại đúng loại tự động nộp.
                if (!autoSubmitSucceeded.value && autoSubmit) {
                    autoSubmitRequested.value = true;
                    autoSubmitReason = submissionReason;
                }

                autoSubmitRetrying.value = false;
            },
        },
    );
}

// ==================== LIFECYCLE ====================

onMounted(() => {
    initializeAnswers();

    initialClientTime = Date.now();

    document.addEventListener(
        'visibilitychange',
        handleVisibilityChange,
    );

    document.addEventListener(
        'fullscreenchange',
        handleFullscreenChange,
    );

    isFullscreen.value = Boolean(document.fullscreenElement);

    updateCountdown();

    timerInterval = setInterval(
        updateCountdown,
        1000,
    );
});

onBeforeUnmount(() => {
    if (timerInterval) {
        clearInterval(timerInterval);
    }

    Object.values(saveTimers).forEach((timer) => {
        clearTimeout(timer);
    });

    document.removeEventListener(
        'visibilitychange',
        handleVisibilityChange,
    );

    document.removeEventListener(
        'fullscreenchange',
        handleFullscreenChange,
    );
});
</script>

<template>
    <Head :title="`Đang làm bài - ${exam.title}`" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 pb-10">
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

                <!-- Header -->
                <div class="mb-6 flex flex-col justify-between gap-4 rounded-3xl border border-sky-100 bg-white p-5 shadow-sm md:flex-row md:items-center">
                    <div>
                        <div class="mb-2 flex flex-wrap items-center gap-2 text-sm font-semibold text-sky-600">
                            <span class="rounded-full bg-sky-100 px-3 py-1">
                                EDUEXAM
                            </span>

                            <span>Phòng thi trực tuyến</span>

                            <span
                                v-if="exam.variant_code"
                                class="rounded-full bg-violet-100 px-3 py-1 text-violet-700"
                            >
                                Mã đề {{ exam.variant_code }}
                            </span>
                        </div>

                        <h1 class="text-2xl font-extrabold text-slate-800">
                            {{ exam.title }}
                        </h1>

                        <p class="mt-1 text-sm text-slate-500">
                            {{ exam.subject?.name }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            @click="toggleFullscreen"
                            :disabled="submitting"
                            class="rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm font-bold text-violet-700 transition hover:bg-violet-100 disabled:opacity-50"
                        >
                            {{
                                isFullscreen
                                    ? 'Thoát toàn màn hình'
                                    : 'Bật toàn màn hình'
                            }}
                        </button>

                        <div class="flex items-center gap-3 rounded-2xl bg-sky-50 px-5 py-3">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-100 text-xl">
                                ⏱️
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-slate-500">
                                    Thời gian còn lại
                                </p>

                                <p
                                    class="text-2xl font-black tabular-nums"
                                    :class="timerIsLow ? 'text-red-600' : 'text-sky-700'"
                                >
                                    {{ formattedTime }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress -->
                <div class="mb-6 rounded-3xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-bold text-slate-800">
                                Tiến độ làm bài
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Đã hoàn thành {{ answeredCount }}/{{ questions.length }} câu hỏi
                            </p>
                        </div>

                        <span class="rounded-full bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-700">
                            {{ progress }}%
                        </span>
                    </div>

                    <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-sky-400 to-emerald-400 transition-all duration-300"
                            :style="{ width: `${progress}%` }"
                        ></div>
                    </div>
                </div>

                <!-- Save error -->
                <div
                    v-if="saveError"
                    class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-700"
                >
                    {{ saveError }}
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">

                    <!-- Question -->
                    <div class="lg:col-span-8">
                        <div
                            v-if="currentQuestion"
                            class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-8"
                        >
                            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-xl bg-sky-100 px-4 py-2 text-sm font-bold text-sky-700">
                                        Câu {{ currentIndex + 1 }}
                                    </span>

                                    <span class="rounded-xl bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-600">
                                        {{
                                            currentQuestion.type === 'multiple_choice'
                                                ? 'Chọn nhiều đáp án'
                                                : 'Chọn một đáp án'
                                        }}
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="toggleMark(currentQuestion.id)"
                                    :disabled="submitting"
                                    class="rounded-xl px-4 py-2 text-sm font-semibold transition disabled:opacity-50"
                                    :class="markedQuestions.includes(currentQuestion.id)
                                        ? 'bg-amber-100 text-amber-700'
                                        : 'bg-slate-100 text-slate-600 hover:bg-amber-50'"
                                >
                                    {{
                                        markedQuestions.includes(currentQuestion.id)
                                            ? '★ Đã đánh dấu'
                                            : '☆ Đánh dấu'
                                    }}
                                </button>
                            </div>

                            <!-- Save status -->
                            <div
                                v-if="saveStatusText(currentQuestion.id)"
                                class="mb-4 text-xs font-semibold"
                                :class="{
                                    'text-slate-400': getSaveStatus(currentQuestion.id) === 'pending',
                                    'text-sky-600': getSaveStatus(currentQuestion.id) === 'saving',
                                    'text-emerald-600': getSaveStatus(currentQuestion.id) === 'saved',
                                    'text-red-600': getSaveStatus(currentQuestion.id) === 'error',
                                }"
                            >
                                {{ saveStatusText(currentQuestion.id) }}
                            </div>

                            <h2 class="mb-8 whitespace-pre-line text-lg font-bold leading-8 text-slate-800">
                                {{ currentQuestion.content }}
                            </h2>

                            <!-- Options -->
                            <div class="space-y-3">
                                <button
                                    v-for="(option, index) in currentQuestion.options"
                                    :key="option.id"
                                    type="button"
                                    @click="chooseOption(currentQuestion, option.id)"
                                    :disabled="submitting"
                                    class="flex w-full items-start gap-4 rounded-2xl border-2 p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-60"
                                    :class="isSelected(currentQuestion.id, option.id)
                                        ? 'border-sky-400 bg-sky-50'
                                        : 'border-slate-100 bg-white hover:border-sky-200 hover:bg-sky-50/50'"
                                >
                                    <span
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm font-bold"
                                        :class="isSelected(currentQuestion.id, option.id)
                                            ? 'bg-sky-500 text-white'
                                            : 'bg-slate-100 text-slate-600'"
                                    >
                                        {{ String.fromCharCode(65 + index) }}
                                    </span>

                                    <span class="pt-1 text-sm leading-6 text-slate-700">
                                        {{ option.content }}
                                    </span>

                                    <span
                                        v-if="isSelected(currentQuestion.id, option.id)"
                                        class="ml-auto text-sky-600"
                                    >
                                        ✓
                                    </span>
                                </button>
                            </div>

                            <!-- Navigation -->
                            <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-6">
                                <button
                                    type="button"
                                    @click="goToQuestion(currentIndex - 1)"
                                    :disabled="currentIndex === 0"
                                    class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                                >
                                    ← Câu trước
                                </button>

                                <span class="text-sm font-medium text-slate-400">
                                    {{ currentIndex + 1 }} / {{ questions.length }}
                                </span>

                                <button
                                    type="button"
                                    @click="goToQuestion(currentIndex + 1)"
                                    :disabled="currentIndex === questions.length - 1"
                                    class="rounded-xl bg-sky-500 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-sky-600 disabled:cursor-not-allowed disabled:opacity-40"
                                >
                                    Câu tiếp theo →
                                </button>
                            </div>
                        </div>

                        <div
                            v-else
                            class="rounded-3xl bg-white p-10 text-center text-slate-500 shadow-sm"
                        >
                            Đề thi hiện chưa có câu hỏi.
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="space-y-6 lg:col-span-4">

                        <!-- Question navigation -->
                        <div class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm">
                            <h3 class="mb-4 font-extrabold text-slate-800">
                                Bảng câu hỏi
                            </h3>

                            <div class="mb-5 flex flex-wrap gap-3 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="h-3 w-3 rounded bg-emerald-400"></span>
                                    Đã làm
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="h-3 w-3 rounded bg-slate-200"></span>
                                    Chưa làm
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="h-3 w-3 rounded bg-amber-400"></span>
                                    Đánh dấu
                                </div>
                            </div>

                            <div class="grid grid-cols-5 gap-2 sm:grid-cols-6">
                                <button
                                    v-for="(question, index) in questions"
                                    :key="question.id"
                                    type="button"
                                    @click="goToQuestion(index)"
                                    class="relative flex aspect-square items-center justify-center rounded-xl text-sm font-bold transition"
                                    :class="[
                                        currentIndex === index
                                            ? 'ring-2 ring-sky-500 ring-offset-2'
                                            : '',

                                        markedQuestions.includes(question.id)
                                            ? 'bg-amber-100 text-amber-700'
                                            : getSelected(question.id).length
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : 'bg-slate-100 text-slate-500 hover:bg-sky-100'
                                    ]"
                                >
                                    {{ index + 1 }}
                                </button>
                            </div>
                        </div>

                        <!-- Summary -->
                        <div class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm">
                            <h3 class="mb-4 font-extrabold text-slate-800">
                                Tổng kết bài làm
                            </h3>

                            <div class="space-y-3">
                                <div class="flex items-center justify-between rounded-xl bg-emerald-50 p-3">
                                    <span class="text-sm font-medium text-emerald-700">
                                        Đã trả lời
                                    </span>

                                    <strong class="text-emerald-700">
                                        {{ answeredCount }}
                                    </strong>
                                </div>

                                <div class="flex items-center justify-between rounded-xl bg-slate-50 p-3">
                                    <span class="text-sm font-medium text-slate-600">
                                        Chưa trả lời
                                    </span>

                                    <strong class="text-slate-700">
                                        {{ unansweredCount }}
                                    </strong>
                                </div>

                                <div class="flex items-center justify-between rounded-xl bg-amber-50 p-3">
                                    <span class="text-sm font-medium text-amber-700">
                                        Đánh dấu xem lại
                                    </span>

                                    <strong class="text-amber-700">
                                        {{ markedQuestions.length }}
                                    </strong>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="showSubmitConfirm = true"
                                :disabled="submitting"
                                class="mt-6 w-full rounded-2xl bg-gradient-to-r from-emerald-400 to-teal-500 px-5 py-4 font-extrabold text-white shadow-lg shadow-emerald-100 transition hover:-translate-y-0.5 hover:shadow-xl disabled:opacity-50"
                            >
                                {{ submitting ? 'Đang nộp bài...' : 'Nộp bài thi ✓' }}
                            </button>

                            <p class="mt-3 text-center text-xs leading-5 text-slate-400">
                                Đáp án được tự động lưu trong quá trình làm bài.
                                Vui lòng kiểm tra lại trước khi nộp.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Submit confirmation -->
                <div
                    v-if="showSubmitConfirm"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-sm"
                >
                    <div class="w-full max-w-md rounded-3xl bg-white p-7 shadow-2xl">
                        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-100 text-3xl">
                            📝
                        </div>

                        <h2 class="text-center text-xl font-extrabold text-slate-800">
                            Xác nhận nộp bài?
                        </h2>

                        <p class="mt-3 text-center text-sm leading-6 text-slate-500">
                            Bạn đã trả lời
                            {{ answeredCount }}/{{ questions.length }} câu.

                            <span v-if="unansweredCount > 0">
                                Còn {{ unansweredCount }} câu chưa trả lời.
                            </span>

                            Sau khi nộp, bạn sẽ không thể tiếp tục làm bài.
                        </p>

                        <div class="mt-6 flex gap-3">
                            <button
                                type="button"
                                @click="showSubmitConfirm = false"
                                :disabled="submitting"
                                class="flex-1 rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-50"
                            >
                                Tiếp tục làm
                            </button>

                            <button
                                type="button"
                                @click="submitExam(false)"
                                :disabled="submitting"
                                class="flex-1 rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-600 disabled:opacity-50"
                            >
                                {{
                                    submitting
                                        ? 'Đang lưu và nộp...'
                                        : 'Xác nhận nộp'
                                }}
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
