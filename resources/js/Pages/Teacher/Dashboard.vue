
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Trang giảng viên" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Trang giảng viên
            </h2>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-purple-50 py-10">
            <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">

                <div class="overflow-hidden rounded-3xl border border-blue-100 bg-gradient-to-r from-blue-100 via-purple-50 to-pink-100 p-8 shadow-sm">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <p class="mb-2 font-medium text-blue-600">
                                ✨ Không gian giảng dạy EduExam
                            </p>
                            <h1 class="mb-3 text-3xl font-extrabold text-gray-800">
                                Xin chào, Giảng viên!
                            </h1>
                            <p class="text-gray-600">
                                Chào mừng bạn đến với hệ thống thi trắc nghiệm trực tuyến.
                            </p>
                        </div>

                        <div class="hidden text-6xl sm:block">
                            🎓
                        </div>
                    </div>
                </div>

                <div>
                    <div class="mb-5">
                        <h3 class="text-xl font-bold text-gray-800">
                            Chức năng giảng viên
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Quản lý học liệu và tổ chức các kỳ thi trực tuyến.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">

                        <!-- Quản lý chương -->
                        <Link
                            :href="route('teacher.chapters.index')"
                            class="group rounded-2xl border border-blue-100 bg-blue-50/70 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-2xl">
                                📚
                            </div>
                            <h4 class="mb-2 font-bold text-gray-800">
                                Quản lý chương
                            </h4>
                            <p class="text-sm leading-6 text-gray-600">
                                Thêm, sửa, xóa và sắp xếp chương theo môn học.
                            </p>
                            <p class="mt-5 font-semibold text-blue-600">
                                Truy cập →
                            </p>
                        </Link>

                        <!-- Ngân hàng câu hỏi -->
                        <Link
                            :href="route('teacher.questions.index')"
                            class="group rounded-2xl border border-green-100 bg-green-50/70 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-2xl">
                                📝
                            </div>
                            <h4 class="mb-2 font-bold text-gray-800">
                                Ngân hàng câu hỏi
                            </h4>
                            <p class="text-sm leading-6 text-gray-600">
                                Quản lý và phân loại câu hỏi trắc nghiệm theo chương và mức độ Bloom.
                            </p>
                            <p class="mt-5 font-semibold text-green-600">
                                Truy cập →
                            </p>
                        </Link>

                        <!-- Import câu hỏi -->
                        <Link
                            :href="route('teacher.questions.import')"
                            class="group rounded-2xl border border-purple-100 bg-purple-50/70 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-purple-100 text-2xl">
                                📥
                            </div>
                            <h4 class="mb-2 font-bold text-gray-800">
                                Import câu hỏi
                            </h4>
                            <p class="text-sm leading-6 text-gray-600">
                                Nhập hàng loạt câu hỏi từ file Excel theo mẫu EduExam.
                            </p>
                            <p class="mt-5 font-semibold text-purple-600">
                                Truy cập →
                            </p>
                        </Link>

                        <!-- Quản lý đề thi -->
                        <Link
                            :href="route('teacher.exams.index')"
                            class="group rounded-2xl border border-orange-100 bg-orange-50/70 p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-orange-100 text-2xl">
                                📋
                            </div>
                            <h4 class="mb-2 font-bold text-gray-800">
                                Quản lý đề thi
                            </h4>
                            <p class="text-sm leading-6 text-gray-600">
                                Tạo đề thi thủ công, chọn câu hỏi, thiết lập thời gian và thang điểm.
                            </p>
                            <p class="mt-5 font-semibold text-orange-600">
                                Truy cập →
                            </p>
                        </Link>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
