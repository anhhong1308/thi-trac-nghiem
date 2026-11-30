
<script setup>
import { reactive } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    majorRegistrations: {
        type: Array,
        default: () => [],
    },
    subjectRegistrations: {
        type: Array,
        default: () => [],
    },
});

// Form nhập lý do từ chối
const majorRejectForms = reactive({});
const subjectRejectForms = reactive({});

// Form xử lý duyệt
const majorApproveForms = reactive({});
const subjectApproveForms = reactive({});

// Khởi tạo form theo từng đăng ký chuyên ngành
props.majorRegistrations.forEach((item) => {
    majorRejectForms[item.id] = useForm({
        rejection_reason: '',
    });

    majorApproveForms[item.id] = useForm({});
});

// Khởi tạo form theo từng đăng ký môn học
props.subjectRegistrations.forEach((item) => {
    subjectRejectForms[item.id] = useForm({
        rejection_reason: '',
    });

    subjectApproveForms[item.id] = useForm({});
});

// Duyệt chuyên ngành
function approveMajor(id) {
    if (!confirm('Bạn có chắc chắn muốn duyệt đăng ký chuyên ngành này?')) {
        return;
    }

    majorApproveForms[id].patch(
        route('admin.teacher-registrations.majors.approve', id)
    );
}

// Từ chối chuyên ngành
function rejectMajor(id) {
    const form = majorRejectForms[id];

    if (!form.rejection_reason.trim()) {
        alert('Vui lòng nhập lý do từ chối.');
        return;
    }

    form.patch(
        route('admin.teacher-registrations.majors.reject', id),
        {
            onSuccess: () => {
                form.reset();
            },
        }
    );
}

// Duyệt môn học
function approveSubject(id) {
    if (!confirm('Bạn có chắc chắn muốn duyệt đăng ký môn học này?')) {
        return;
    }

    subjectApproveForms[id].patch(
        route('admin.teacher-registrations.subjects.approve', id)
    );
}

// Từ chối môn học
function rejectSubject(id) {
    const form = subjectRejectForms[id];

    if (!form.rejection_reason.trim()) {
        alert('Vui lòng nhập lý do từ chối.');
        return;
    }

    form.patch(
        route('admin.teacher-registrations.subjects.reject', id),
        {
            onSuccess: () => {
                form.reset();
            },
        }
    );
}

// Tên trạng thái
function statusLabel(status) {
    switch (status) {
        case 'approved':
            return 'Đã duyệt';
        case 'rejected':
            return 'Đã từ chối';
        default:
            return 'Chờ duyệt';
    }
}

// Màu trạng thái
function statusClass(status) {
    switch (status) {
        case 'approved':
            return 'bg-green-100 text-green-700';
        case 'rejected':
            return 'bg-red-100 text-red-700';
        default:
            return 'bg-yellow-100 text-yellow-700';
    }
}

// Định dạng ngày giờ từ UTC sang giờ Việt Nam
function formatDate(date) {
    if (!date) return '—';

    try {
        // Database lưu dạng YYYY-MM-DD HH:mm:ss theo UTC.
        // Bổ sung Z để JavaScript hiểu đây là thời gian UTC.
        const dateString = String(date).trim();

        const utcDate = /(?:Z|[+-]\d{2}:\d{2})$/i.test(dateString)
            ? new Date(dateString)
            : new Date(dateString.replace(' ', 'T') + 'Z');

        if (Number.isNaN(utcDate.getTime())) {
            return '—';
        }

        return new Intl.DateTimeFormat('vi-VN', {
            timeZone: 'Asia/Ho_Chi_Minh',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        }).format(utcDate);
    } catch (error) {
        console.error('Lỗi định dạng ngày đăng ký:', error);
        return '—';
    }
}
</script>

<template>
    <Head title="Duyệt đăng ký giảng viên" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Duyệt đăng ký giảng viên
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">

                <!-- Giới thiệu -->
                <div class="rounded-2xl border border-orange-100 bg-gradient-to-r from-orange-50 to-pink-50 p-6 shadow-sm">
                    <h1 class="text-2xl font-bold text-gray-800">
                        Quản lý đăng ký giảng viên
                    </h1>

                    <p class="mt-2 text-gray-600">
                        Xem xét và phê duyệt chuyên ngành, môn học mà giảng viên đăng ký tham gia giảng dạy.
                    </p>
                </div>

                <!-- THỐNG KÊ -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-purple-100 bg-purple-50 p-5">
                        <p class="text-sm text-purple-700">Tổng đăng ký chuyên ngành</p>
                        <p class="mt-2 text-2xl font-bold text-purple-800">
                            {{ majorRegistrations.length }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-blue-100 bg-blue-50 p-5">
                        <p class="text-sm text-blue-700">Tổng đăng ký môn học</p>
                        <p class="mt-2 text-2xl font-bold text-blue-800">
                            {{ subjectRegistrations.length }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-yellow-100 bg-yellow-50 p-5">
                        <p class="text-sm text-yellow-700">Tổng yêu cầu chờ duyệt</p>
                        <p class="mt-2 text-2xl font-bold text-yellow-800">
                            {{
                                majorRegistrations.filter(item => item.status === 'pending').length
                                + subjectRegistrations.filter(item => item.status === 'pending').length
                            }}
                        </p>
                    </div>
                </div>

                <!-- ĐĂNG KÝ CHUYÊN NGÀNH -->
                <section class="rounded-2xl bg-white p-6 shadow-sm">
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-bold text-purple-800">
                                🎓 Đăng ký chuyên ngành
                            </h2>

                            <p class="mt-1 text-sm text-gray-500">
                                Danh sách giảng viên đăng ký chuyên ngành.
                            </p>
                        </div>

                        <span class="rounded-full bg-purple-100 px-4 py-2 text-sm font-medium text-purple-700">
                            {{ majorRegistrations.length }} đăng ký
                        </span>
                    </div>

                    <div
                        v-if="majorRegistrations.length === 0"
                        class="rounded-xl bg-gray-50 p-8 text-center text-gray-500"
                    >
                        Chưa có đăng ký chuyên ngành nào.
                    </div>

                    <div v-else class="space-y-5">
                        <div
                            v-for="registration in majorRegistrations"
                            :key="'major-' + registration.id"
                            class="rounded-xl border border-purple-100 bg-purple-50/50 p-5"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">
                                        {{ registration.teacher_name }}
                                    </h3>

                                    <p class="text-sm text-gray-500">
                                        {{ registration.teacher_email }}
                                    </p>

                                    <div class="mt-3">
                                        <span class="font-medium text-purple-800">
                                            {{ registration.major_name }}
                                        </span>

                                        <span class="ml-2 rounded bg-white px-2 py-1 text-xs text-gray-500">
                                            {{ registration.major_code }}
                                        </span>
                                    </div>

                                    <p class="mt-2 text-xs text-gray-500">
                                        Ngày đăng ký:
                                        {{ formatDate(registration.created_at) }}
                                    </p>
                                </div>

                                <span
                                    class="rounded-full px-3 py-1 text-sm font-medium"
                                    :class="statusClass(registration.status)"
                                >
                                    {{ statusLabel(registration.status) }}
                                </span>
                            </div>

                            <div
                                v-if="registration.rejection_reason"
                                class="mt-4 rounded-lg border border-red-100 bg-red-50 p-3 text-sm text-red-700"
                            >
                                <strong>Lý do từ chối:</strong>
                                {{ registration.rejection_reason }}
                            </div>

                            <div
                                v-if="registration.status === 'pending'"
                                class="mt-5 space-y-3 border-t border-purple-100 pt-4"
                            >
                                <button
                                    type="button"
                                    :disabled="majorApproveForms[registration.id].processing"
                                    @click="approveMajor(registration.id)"
                                    class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-green-700 disabled:opacity-50"
                                >
                                    ✓ Duyệt chuyên ngành
                                </button>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        Lý do từ chối (nếu có)
                                    </label>

                                    <textarea
                                        v-model="majorRejectForms[registration.id].rejection_reason"
                                        rows="2"
                                        maxlength="2000"
                                        class="w-full rounded-lg border-gray-300 text-sm focus:border-red-400 focus:ring-red-400"
                                        placeholder="Nhập lý do từ chối đăng ký..."
                                    ></textarea>

                                    <p
                                        v-if="majorRejectForms[registration.id].errors.rejection_reason"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ majorRejectForms[registration.id].errors.rejection_reason }}
                                    </p>

                                    <button
                                        type="button"
                                        :disabled="majorRejectForms[registration.id].processing"
                                        @click="rejectMajor(registration.id)"
                                        class="mt-2 rounded-lg bg-red-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-600 disabled:opacity-50"
                                    >
                                        ✕ Từ chối
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ĐĂNG KÝ MÔN HỌC -->
                <section class="rounded-2xl bg-white p-6 shadow-sm">
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-bold text-blue-800">
                                📚 Đăng ký môn học
                            </h2>

                            <p class="mt-1 text-sm text-gray-500">
                                Danh sách giảng viên đăng ký môn học thuộc chuyên ngành.
                            </p>
                        </div>

                        <span class="rounded-full bg-blue-100 px-4 py-2 text-sm font-medium text-blue-700">
                            {{ subjectRegistrations.length }} đăng ký
                        </span>
                    </div>

                    <div
                        v-if="subjectRegistrations.length === 0"
                        class="rounded-xl bg-gray-50 p-8 text-center text-gray-500"
                    >
                        Chưa có đăng ký môn học nào.
                    </div>

                    <div v-else class="space-y-5">
                        <div
                            v-for="registration in subjectRegistrations"
                            :key="'subject-' + registration.id"
                            class="rounded-xl border border-blue-100 bg-blue-50/50 p-5"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">
                                        {{ registration.teacher_name }}
                                    </h3>

                                    <p class="text-sm text-gray-500">
                                        {{ registration.teacher_email }}
                                    </p>

                                    <div class="mt-3 space-y-1">
                                        <p class="text-sm text-gray-600">
                                            <span class="font-medium">Chuyên ngành:</span>
                                            {{ registration.major_name }}
                                        </p>

                                        <p class="font-medium text-blue-800">
                                            {{ registration.subject_name }}
                                        </p>

                                        <span class="rounded bg-white px-2 py-1 text-xs text-gray-500">
                                            {{ registration.subject_code }}
                                        </span>
                                    </div>

                                    <p class="mt-2 text-xs text-gray-500">
                                        Ngày đăng ký:
                                        {{ formatDate(registration.created_at) }}
                                    </p>
                                </div>

                                <span
                                    class="rounded-full px-3 py-1 text-sm font-medium"
                                    :class="statusClass(registration.status)"
                                >
                                    {{ statusLabel(registration.status) }}
                                </span>
                            </div>

                            <div
                                v-if="registration.rejection_reason"
                                class="mt-4 rounded-lg border border-red-100 bg-red-50 p-3 text-sm text-red-700"
                            >
                                <strong>Lý do từ chối:</strong>
                                {{ registration.rejection_reason }}
                            </div>

                            <div
                                v-if="registration.status === 'pending'"
                                class="mt-5 space-y-3 border-t border-blue-100 pt-4"
                            >
                                <button
                                    type="button"
                                    :disabled="subjectApproveForms[registration.id].processing"
                                    @click="approveSubject(registration.id)"
                                    class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-green-700 disabled:opacity-50"
                                >
                                    ✓ Duyệt môn học
                                </button>

                                <div>
                                    <label class="mb-2 block text-sm font-medium text-gray-700">
                                        Lý do từ chối (nếu có)
                                    </label>

                                    <textarea
                                        v-model="subjectRejectForms[registration.id].rejection_reason"
                                        rows="2"
                                        maxlength="2000"
                                        class="w-full rounded-lg border-gray-300 text-sm focus:border-red-400 focus:ring-red-400"
                                        placeholder="Nhập lý do từ chối đăng ký..."
                                    ></textarea>

                                    <p
                                        v-if="subjectRejectForms[registration.id].errors.rejection_reason"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ subjectRejectForms[registration.id].errors.rejection_reason }}
                                    </p>

                                    <button
                                        type="button"
                                        :disabled="subjectRejectForms[registration.id].processing"
                                        @click="rejectSubject(registration.id)"
                                        class="mt-2 rounded-lg bg-red-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-600 disabled:opacity-50"
                                    >
                                        ✕ Từ chối
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="text-center text-sm text-gray-500">
                    EduExam · Quản lý đăng ký giảng viên
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
