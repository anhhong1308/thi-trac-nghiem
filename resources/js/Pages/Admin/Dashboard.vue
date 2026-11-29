
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Admin Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Trang quản trị hệ thống
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
                    <div class="p-6 text-gray-900">

                        <h1 class="mb-2 text-2xl font-bold">
                            Xin chào, Quản trị viên!
                        </h1>

                        <p class="mb-8 text-gray-600">
                            Chào mừng bạn đến với hệ thống thi trắc nghiệm trực tuyến EduExam.
                        </p>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">

                            <!-- Quản lý tài khoản -->
                            <Link
                                :href="route('admin.users.index')"
                                class="block rounded-xl border border-blue-100 bg-blue-50 p-6 transition duration-200 hover:-translate-y-1 hover:bg-blue-100 hover:shadow-md"
                            >
                                <div class="mb-3 text-3xl">👥</div>

                                <h3 class="text-lg font-semibold text-blue-800">
                                    Quản lý tài khoản
                                </h3>

                                <p class="mt-2 text-sm text-gray-600">
                                    Quản lý tài khoản Admin, Giảng viên và Sinh viên.
                                </p>

                                <p class="mt-4 font-medium text-blue-700">
                                    Truy cập ngay →
                                </p>
                            </Link>

                            <!-- Quản lý môn học -->
                            <Link
                                :href="route('admin.subjects.index')"
                                class="block rounded-xl border border-green-100 bg-green-50 p-6 transition duration-200 hover:-translate-y-1 hover:bg-green-100 hover:shadow-md"
                            >
                                <div class="mb-3 text-3xl">📚</div>

                                <h3 class="text-lg font-semibold text-green-800">
                                    Quản lý môn học
                                </h3>

                                <p class="mt-2 text-sm text-gray-600">
                                    Thêm, sửa, xóa môn học và quản lý thông tin môn học.
                                </p>

                                <p class="mt-4 font-medium text-green-700">
                                    Truy cập ngay →
                                </p>
                            </Link>

                            <!-- Quản lý chuyên ngành -->
                            <Link
                                :href="route('admin.majors.index')"
                                class="block rounded-xl border border-purple-100 bg-purple-50 p-6 transition duration-200 hover:-translate-y-1 hover:bg-purple-100 hover:shadow-md"
                            >
                                <div class="mb-3 text-3xl">🎓</div>

                                <h3 class="text-lg font-semibold text-purple-800">
                                    Quản lý chuyên ngành
                                </h3>

                                <p class="mt-2 text-sm text-gray-600">
                                    Quản lý chuyên ngành và các môn học thuộc từng chuyên ngành.
                                </p>

                                <p class="mt-4 font-medium text-purple-700">
                                    Truy cập ngay →
                                </p>
                            </Link>

                            <!-- Duyệt đăng ký giảng viên -->
                            <Link
                                :href="route('admin.teacher-registrations.index')"
                                class="block rounded-xl border border-orange-100 bg-orange-50 p-6 transition duration-200 hover:-translate-y-1 hover:bg-orange-100 hover:shadow-md"
                            >
                                <div class="mb-3 text-3xl">📝</div>

                                <h3 class="text-lg font-semibold text-orange-800">
                                    Duyệt đăng ký giảng viên
                                </h3>

                                <p class="mt-2 text-sm text-gray-600">
                                    Xem xét, phê duyệt hoặc từ chối đăng ký chuyên ngành và môn học.
                                </p>

                                <p class="mt-4 font-medium text-orange-700">
                                    Truy cập ngay →
                                </p>
                            </Link>

                            <!-- Quản lý hệ thống -->
                            <div class="rounded-xl border border-pink-100 bg-pink-50 p-6">
                                <div class="mb-3 text-3xl">⚙️</div>

                                <h3 class="text-lg font-semibold text-pink-800">
                                    Quản lý hệ thống
                                </h3>

                                <p class="mt-2 text-sm text-gray-600">
                                    Theo dõi và quản lý hoạt động của hệ thống.
                                </p>

                                <p class="mt-4 text-sm text-gray-500">
                                    Đang phát triển
                                </p>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
