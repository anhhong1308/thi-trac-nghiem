
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({
    majors: {
        type: Array,
        default: () => [],
    },
});

// Form đăng ký chuyên ngành
const form = useForm({
    major_id: null,
});

// Form đăng ký môn học
const subjectForm = useForm({
    major_id: null,
    subject_id: null,
});

const registerMajor = (majorId) => {
    form.major_id = majorId;

    form.post(route('teacher.major-registration.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const registerSubject = (majorId, subjectId) => {
    subjectForm.major_id = majorId;
    subjectForm.subject_id = subjectId;

    subjectForm.post(route('teacher.major-registration.subjects.store'), {
        preserveScroll: true,
        onSuccess: () => subjectForm.reset(),
    });
};

const statusLabel = (status) => {
    const labels = {
        pending: 'Đang chờ duyệt',
        approved: 'Đã được duyệt',
        rejected: 'Đã bị từ chối',
    };

    return labels[status] || 'Chưa đăng ký';
};

const statusClass = (status) => {
    const classes = {
        pending: 'bg-yellow-100 text-yellow-800',
        approved: 'bg-green-100 text-green-800',
        rejected: 'bg-red-100 text-red-800',
    };

    return classes[status] || 'bg-gray-100 text-gray-600';
};
</script>

<template>
    <Head title="Đăng ký chuyên ngành và môn học" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Đăng ký chuyên ngành và môn học
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Đăng ký chuyên ngành trước, sau đó chọn các môn học muốn giảng dạy.
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <!-- Hướng dẫn -->
                <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4">
                    <h3 class="font-semibold text-blue-800">
                        Lưu ý khi đăng ký
                    </h3>

                    <p class="mt-1 text-sm leading-6 text-blue-700">
                        Bước 1: Chọn chuyên ngành phù hợp và gửi đăng ký cho Admin.
                        Bước 2: Sau khi chuyên ngành được duyệt, bạn có thể đăng ký
                        từng môn học thuộc chuyên ngành đó. Bạn chỉ được quản lý
                        chương và ngân hàng câu hỏi của những môn học đã được duyệt.
                    </p>
                </div>

                <!-- Lỗi đăng ký chuyên ngành -->
                <div
                    v-if="form.errors.major_id"
                    class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-600"
                >
                    {{ form.errors.major_id }}
                </div>

                <!-- Lỗi đăng ký môn học -->
                <div
                    v-if="subjectForm.errors.major_id || subjectForm.errors.subject_id"
                    class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-600"
                >
                    {{ subjectForm.errors.major_id || subjectForm.errors.subject_id }}
                </div>

                <!-- Chưa có chuyên ngành -->
                <div
                    v-if="majors.length === 0"
                    class="rounded-xl bg-white p-8 text-center shadow-sm"
                >
                    <p class="text-gray-500">
                        Hiện chưa có chuyên ngành nào được mở đăng ký.
                    </p>
                </div>

                <!-- Danh sách chuyên ngành -->
                <div v-else class="space-y-6">
                    <div
                        v-for="major in majors"
                        :key="major.id"
                        class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200"
                    >
                        <div class="p-6">
                            <!-- Thông tin chuyên ngành -->
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                <div>
                                    <h3 class="text-lg font-bold text-gray-800">
                                        {{ major.name }}
                                    </h3>

                                    <p class="mt-1 text-sm text-gray-500">
                                        Mã chuyên ngành: {{ major.code }}
                                    </p>

                                    <p
                                        v-if="major.description"
                                        class="mt-2 text-sm text-gray-600"
                                    >
                                        {{ major.description }}
                                    </p>
                                </div>

                                <span
                                    class="w-fit whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold"
                                    :class="statusClass(major.registration?.status)"
                                >
                                    {{ statusLabel(major.registration?.status) }}
                                </span>
                            </div>

                            <!-- Lý do từ chối chuyên ngành -->
                            <div
                                v-if="major.registration?.status === 'rejected'"
                                class="mt-4 rounded-lg border border-red-100 bg-red-50 p-3 text-sm text-red-700"
                            >
                                <p class="font-semibold">Lý do từ chối chuyên ngành:</p>
                                <p class="mt-1">
                                    {{ major.registration.rejection_reason || 'Không có lý do cụ thể.' }}
                                </p>
                            </div>

                            <!-- Nút đăng ký chuyên ngành -->
                            <div class="mt-5">
                                <button
                                    v-if="
                                        !major.registration ||
                                        major.registration.status === 'rejected'
                                    "
                                    type="button"
                                    :disabled="form.processing"
                                    @click="registerMajor(major.id)"
                                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {{
                                        major.registration?.status === 'rejected'
                                            ? 'Đăng ký lại chuyên ngành'
                                            : 'Đăng ký chuyên ngành'
                                    }}
                                </button>

                                <p
                                    v-else-if="major.registration.status === 'pending'"
                                    class="text-sm font-medium text-yellow-700"
                                >
                                    Đăng ký chuyên ngành đang chờ Admin phê duyệt.
                                </p>

                                <p
                                    v-else
                                    class="text-sm font-medium text-green-700"
                                >
                                    Bạn đã được duyệt chuyên ngành này.
                                </p>
                            </div>
                        </div>

                        <!-- Danh sách môn học -->
                        <div class="border-t border-gray-100 bg-gray-50/70 p-6">
                            <div class="mb-4">
                                <h4 class="font-semibold text-gray-800">
                                    Danh sách môn học
                                </h4>
                                <p class="mt-1 text-sm text-gray-500">
                                    Đăng ký những môn học bạn muốn được phân công giảng dạy.
                                </p>
                            </div>

                            <div
                                v-if="major.subjects?.length"
                                class="grid grid-cols-1 gap-4 md:grid-cols-2"
                            >
                                <div
                                    v-for="subject in major.subjects"
                                    :key="subject.id"
                                    class="rounded-lg border border-gray-200 bg-white p-4"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <h5 class="font-semibold text-gray-800">
                                                {{ subject.name }}
                                            </h5>

                                            <p
                                                v-if="subject.code"
                                                class="mt-1 text-xs text-gray-500"
                                            >
                                                Mã môn học: {{ subject.code }}
                                            </p>
                                        </div>

                                        <span
                                            class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold"
                                            :class="statusClass(subject.registration?.status)"
                                        >
                                            {{ statusLabel(subject.registration?.status) }}
                                        </span>
                                    </div>

                                    <!-- Lý do từ chối môn học -->
                                    <div
                                        v-if="subject.registration?.status === 'rejected'"
                                        class="mt-3 rounded-md bg-red-50 p-3 text-xs text-red-700"
                                    >
                                        <p class="font-semibold">
                                            Lý do từ chối:
                                        </p>
                                        <p class="mt-1">
                                            {{ subject.registration.rejection_reason || 'Không có lý do cụ thể.' }}
                                        </p>
                                    </div>

                                    <!-- Chưa được duyệt chuyên ngành -->
                                    <div
                                        v-if="major.registration?.status !== 'approved'"
                                        class="mt-3 text-xs text-gray-500"
                                    >
                                        Bạn cần được duyệt chuyên ngành trước khi đăng ký môn học.
                                    </div>

                                    <!-- Được phép đăng ký môn học -->
                                    <div
                                        v-else-if="
                                            !subject.registration ||
                                            subject.registration.status === 'rejected'
                                        "
                                        class="mt-3"
                                    >
                                        <button
                                            type="button"
                                            :disabled="subjectForm.processing"
                                            @click="registerSubject(major.id, subject.id)"
                                            class="w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-700 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {{
                                                subject.registration?.status === 'rejected'
                                                    ? 'Đăng ký lại môn học'
                                                    : 'Đăng ký môn học'
                                            }}
                                        </button>
                                    </div>

                                    <!-- Đang chờ duyệt -->
                                    <p
                                        v-else-if="subject.registration.status === 'pending'"
                                        class="mt-3 text-xs font-medium text-yellow-700"
                                    >
                                        Môn học đang chờ Admin phê duyệt.
                                    </p>

                                    <!-- Đã được duyệt -->
                                    <p
                                        v-else
                                        class="mt-3 text-xs font-medium text-green-700"
                                    >
                                        Bạn đã được phép giảng dạy môn học này.
                                    </p>
                                </div>
                            </div>

                            <p
                                v-else
                                class="rounded-lg border border-dashed border-gray-300 bg-white p-5 text-center text-sm italic text-gray-400"
                            >
                                Chuyên ngành này hiện chưa có môn học.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
