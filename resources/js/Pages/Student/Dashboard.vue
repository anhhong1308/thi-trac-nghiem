
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Trang sinh viên" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <p class="text-sm font-medium text-indigo-500">
                    KHÔNG GIAN HỌC TẬP
                </p>
                <h2 class="mt-1 text-2xl font-bold text-gray-800">
                    Trang tổng quan sinh viên
                </h2>
            </div>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-violet-50 py-10">
            <div class="mx-auto max-w-7xl space-y-7 px-4 sm:px-6 lg:px-8">

                <!-- Lời chào -->
                <div class="overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-500 via-violet-500 to-pink-400 p-8 text-white shadow-lg sm:p-10">
                    <span class="rounded-full bg-white/20 px-4 py-2 text-sm font-medium">
                        ✨ EduExam dành cho sinh viên
                    </span>

                    <h1 class="mt-6 text-3xl font-extrabold sm:text-4xl">
                        Xin chào, chúc bạn một ngày tốt lành!
                    </h1>

                    <p class="mt-4 max-w-2xl text-sm leading-7 text-white/90 sm:text-base">
                        Chào mừng bạn đến với hệ thống thi trắc nghiệm trực tuyến EduExam.
                        Hãy khám phá các đề thi và thử sức với những kiến thức đã học nhé!
                    </p>

                    <div class="mt-7 flex flex-wrap gap-3">
                        <Link
                            :href="route('student.exams.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 font-bold text-indigo-600 shadow-md transition hover:-translate-y-1 hover:bg-indigo-50"
                        >
                            📝 Xem danh sách đề thi →
                        </Link>

                        <Link
                            :href="route('student.history')"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/40 bg-white/20 px-6 py-3 font-bold text-white shadow-md transition hover:-translate-y-1 hover:bg-white/30"
                        >
                            📚 Lịch sử thi →
                        </Link>
                    </div>
                </div>

                <!-- Các chức năng -->
                <div>
                    <h2 class="mb-4 text-xl font-bold text-gray-800">
                        Chức năng học tập
                    </h2>

                    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">

                        <!-- Danh sách đề thi -->
                        <Link
                            :href="route('student.exams.index')"
                            class="group rounded-2xl border border-sky-100 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-100 text-2xl">
                                📝
                            </div>

                            <h3 class="mt-5 text-lg font-bold text-gray-800 group-hover:text-sky-600">
                                Danh sách đề thi
                            </h3>

                            <p class="mt-2 text-sm leading-6 text-gray-500">
                                Xem các đề thi đã được giảng viên xuất bản và chuẩn bị làm bài.
                            </p>

                            <p class="mt-5 font-semibold text-sky-600">
                                Truy cập ngay →
                            </p>
                        </Link>

                        <!-- Lịch sử thi -->
                        <Link
                            :href="route('student.history')"
                            class="group rounded-2xl border border-violet-100 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                        >
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-violet-100 text-2xl">
                                📚
                            </div>

                            <h3 class="mt-5 text-lg font-bold text-gray-800 group-hover:text-violet-600">
                                Lịch sử thi
                            </h3>

                            <p class="mt-2 text-sm leading-6 text-gray-500">
                                Xem lại các bài thi đã nộp, điểm số và số câu đúng, sai, bỏ trống.
                            </p>

                            <p class="mt-5 font-semibold text-violet-600">
                                Xem lịch sử →
                            </p>
                        </Link>

                        <!-- Hướng dẫn -->
                        <div class="rounded-2xl border border-emerald-100 bg-white p-6 shadow-sm">
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-2xl">
                                📖
                            </div>

                            <h3 class="mt-5 text-lg font-bold text-gray-800">
                                Hướng dẫn làm bài
                            </h3>

                            <p class="mt-2 text-sm leading-6 text-gray-500">
                                Tìm hiểu quy định và cách sử dụng hệ thống thi trực tuyến.
                            </p>
                        </div>

                    </div>
                </div>

                <!-- Lời nhắc -->
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-6">
                    <div class="flex items-start gap-4">
                        <div class="text-3xl">💡</div>
                        <div>
                            <h3 class="font-bold text-emerald-800">
                                Mẹo dành cho bạn
                            </h3>
                            <p class="mt-1 text-sm leading-6 text-emerald-700">
                                Hãy đọc kỹ câu hỏi, phân bổ thời gian hợp lý và kiểm tra đáp án
                                trước khi nộp bài thi.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
