
<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const showingNavigationDropdown = ref(false);

const user = computed(() => page.props.auth?.user || {});
const role = computed(() => user.value.role);

const flashSuccess = computed(() => page.props.flash?.success || '');
const flashError = computed(() => page.props.flash?.error || '');

const visibleSuccess = ref('');
const visibleError = ref('');
let flashTimeout = null;

const clearFlash = () => {
    visibleSuccess.value = '';
    visibleError.value = '';

    if (flashTimeout) {
        clearTimeout(flashTimeout);
        flashTimeout = null;
    }
};

const closeFlash = () => {
    clearFlash();
};

watch(
    [flashSuccess, flashError],
    ([success, error]) => {
        clearFlash();

        visibleSuccess.value = success || '';
        visibleError.value = error || '';

        if (visibleSuccess.value || visibleError.value) {
            flashTimeout = setTimeout(() => {
                clearFlash();
            }, 5000);
        }
    },
    { immediate: true }
);

onUnmounted(() => {
    if (flashTimeout) {
        clearTimeout(flashTimeout);
    }
});

const roleName = computed(() => ({
    admin: 'Quản trị viên',
    teacher: 'Giảng viên',
    student: 'Sinh viên',
}[role.value] || 'Người dùng'));

const dashboardRoute = computed(() => {
    if (role.value === 'admin') return 'admin.dashboard';
    if (role.value === 'teacher') return 'teacher.dashboard';
    return 'student.dashboard';
});

const menuGroups = computed(() => {
    if (role.value === 'admin') {
        return [
            {
                title: 'TỔNG QUAN',
                items: [
                    {
                        label: 'Tổng quan',
                        icon: '⌂',
                        route: 'admin.dashboard',
                        color: 'blue',
                    },
                ],
            },
            {
                title: 'QUẢN LÝ HỆ THỐNG',
                items: [
                    {
                        label: 'Tài khoản',
                        icon: '♙',
                        route: 'admin.users.index',
                        color: 'pink',
                    },
                    {
                        label: 'Chuyên ngành',
                        icon: '▦',
                        route: 'admin.majors.index',
                        color: 'purple',
                    },
                    {
                        label: 'Môn học',
                        icon: '▤',
                        route: 'admin.subjects.index',
                        color: 'green',
                    },
                ],
            },
        ];
    }

    if (role.value === 'teacher') {
        return [
            {
                title: 'KHÔNG GIAN GIẢNG DẠY',
                items: [
                    {
                        label: 'Tổng quan',
                        icon: '⌂',
                        route: 'teacher.dashboard',
                        color: 'blue',
                    },
                    {
                        label: 'Đăng ký chuyên ngành',
                        icon: '▦',
                        route: 'teacher.major-registration.index',
                        color: 'purple',
                    },
                    {
                        label: 'Quản lý chương',
                        icon: '▤',
                        route: 'teacher.chapters.index',
                        color: 'green',
                    },
                    {
                        label: 'Ngân hàng câu hỏi',
                        icon: '☷',
                        route: 'teacher.questions.index',
                        color: 'orange',
                    },
                    {
                        label: 'Import câu hỏi',
                        icon: '⇧',
                        route: 'teacher.questions.import',
                        color: 'pink',
                    },
                ],
            },
        ];
    }

    return [
        {
            title: 'KHÔNG GIAN HỌC TẬP',
            items: [
                {
                    label: 'Tổng quan',
                    icon: '⌂',
                    route: 'student.dashboard',
                    color: 'blue',
                },
            ],
        },
    ];
});

const isActive = (routeName) => route().current(routeName);
const canVisit = (routeName) => route().has(routeName);
</script>

<template>
    <div class="min-h-screen bg-[#F7F8FC] text-slate-700">
        <div class="flex min-h-screen">

            <!-- Sidebar desktop -->
            <aside class="hidden w-[260px] shrink-0 border-r border-slate-100 bg-white lg:flex lg:flex-col">

                <!-- Logo -->
                <div class="flex h-[82px] items-center gap-3 border-b border-slate-100 px-6">
                    <Link
                        :href="route(dashboardRoute)"
                        class="flex items-center gap-3 rounded-xl transition hover:opacity-80"
                        title="Quay về trang tổng quan"
                    >
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-400 to-violet-400 text-xl font-bold text-white shadow-lg shadow-blue-100">
                            E
                        </div>

                        <div>
                            <h1 class="text-lg font-extrabold tracking-tight text-slate-800">
                                Edu<span class="text-blue-500">Exam</span>
                            </h1>
                            <p class="text-[10px] font-semibold uppercase tracking-[2px] text-slate-400">
                                Online Examination
                            </p>
                        </div>
                    </Link>
                </div>

                <!-- User information -->
                <div class="border-b border-slate-100 px-5 py-5">
                    <div class="flex items-center gap-3 rounded-2xl bg-gradient-to-r from-blue-50 to-purple-50 p-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-lg font-bold text-blue-500 shadow-sm">
                            {{ user.name?.charAt(0)?.toUpperCase() || 'U' }}
                        </div>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-800">
                                {{ user.name }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ roleName }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Sidebar menu -->
                <nav class="flex-1 space-y-7 overflow-y-auto px-4 py-6">
                    <div v-for="group in menuGroups" :key="group.title">
                        <p class="mb-3 px-3 text-[10px] font-extrabold tracking-[1.5px] text-slate-400">
                            {{ group.title }}
                        </p>

                        <div class="space-y-1.5">
                            <template v-for="item in group.items" :key="item.route">
                                <Link
                                    v-if="canVisit(item.route)"
                                    :href="route(item.route)"
                                    class="group flex items-center gap-3 rounded-xl px-3 py-3 text-[13px] font-semibold transition-all duration-200"
                                    :class="isActive(item.route)
                                        ? 'bg-blue-50 text-blue-600 shadow-sm'
                                        : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800'"
                                >
                                    <span
                                        class="flex h-9 w-9 items-center justify-center rounded-xl text-lg transition"
                                        :class="{
                                            'bg-blue-100 text-blue-600': item.color === 'blue',
                                            'bg-pink-100 text-pink-600': item.color === 'pink',
                                            'bg-purple-100 text-purple-600': item.color === 'purple',
                                            'bg-green-100 text-green-600': item.color === 'green',
                                            'bg-orange-100 text-orange-600': item.color === 'orange',
                                        }"
                                    >
                                        {{ item.icon }}
                                    </span>

                                    {{ item.label }}

                                    <span
                                        v-if="isActive(item.route)"
                                        class="ml-auto h-2 w-2 rounded-full bg-blue-500"
                                    ></span>
                                </Link>
                            </template>
                        </div>
                    </div>
                </nav>

                <!-- Sidebar footer -->
                <div class="border-t border-slate-100 p-4">
                    <div class="rounded-2xl bg-gradient-to-br from-blue-50 via-purple-50 to-pink-50 p-4">
                        <p class="text-xs font-bold text-slate-700">
                            EduExam
                        </p>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-500">
                            Hệ thống thi trắc nghiệm trực tuyến
                        </p>
                    </div>
                </div>
            </aside>

            <!-- Main content -->
            <div class="flex min-w-0 flex-1 flex-col">

                <!-- Topbar -->
                <header class="sticky top-0 z-30 flex min-h-[82px] items-center justify-between border-b border-slate-100 bg-white/90 px-4 py-3 backdrop-blur-xl sm:px-8">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-xl text-blue-600 lg:hidden"
                        >
                            ☰
                        </button>

                        <div>
                            <p class="text-xs font-medium text-slate-400">
                                Xin chào, chúc bạn một ngày tốt lành!
                            </p>
                            <h2 class="text-base font-extrabold text-slate-800 sm:text-lg">
                                {{ roleName }}
                            </h2>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-4">
                        <Link
                            :href="route(dashboardRoute)"
                            class="rounded-xl bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-500 transition hover:bg-blue-50 hover:text-blue-600 sm:px-4"
                            title="Quay về trang tổng quan"
                        >
                            ✨ EduExam
                        </Link>

                        <div class="relative">
                            <button
                                type="button"
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-pink-50 text-lg text-pink-500"
                                title="Thông báo"
                            >
                                ♡
                            </button>
                        </div>

                        <div class="hidden h-9 w-px bg-slate-100 sm:block"></div>

                        <div class="hidden items-center gap-2 sm:flex">
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-blue-300 to-purple-300 font-bold text-white shadow-sm">
                                {{ user.name?.charAt(0)?.toUpperCase() || 'U' }}
                            </div>

                            <div>
                                <p class="max-w-[130px] truncate text-xs font-bold text-slate-700">
                                    {{ user.name }}
                                </p>
                                <p class="text-[11px] text-slate-400">
                                    {{ roleName }}
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="flex items-center gap-2 rounded-xl bg-rose-50 px-3 py-2.5 text-xs font-bold text-rose-500 transition hover:bg-rose-100 hover:text-rose-700 sm:px-4"
                            title="Đăng xuất tài khoản"
                        >
                            <span class="text-base">↪</span>
                            <span class="hidden sm:inline">Đăng xuất</span>
                        </Link>
                    </div>
                </header>

                <!-- Mobile navigation -->
                <div
                    v-if="showingNavigationDropdown"
                    class="border-b border-slate-100 bg-white px-4 py-4 shadow-lg lg:hidden"
                >
                    <Link
                        :href="route(dashboardRoute)"
                        @click="showingNavigationDropdown = false"
                        class="mb-4 flex items-center gap-2 rounded-xl bg-blue-50 p-3 font-bold text-blue-600"
                    >
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-400 to-violet-400 text-white">
                            E
                        </span>
                        EduExam
                    </Link>

                    <div v-for="group in menuGroups" :key="group.title" class="mb-4">
                        <p class="mb-2 text-[10px] font-bold tracking-widest text-slate-400">
                            {{ group.title }}
                        </p>

                        <Link
                            v-for="item in group.items"
                            v-show="canVisit(item.route)"
                            :key="item.route"
                            :href="route(item.route)"
                            @click="showingNavigationDropdown = false"
                            class="block rounded-xl px-4 py-3 text-sm font-semibold"
                            :class="isActive(item.route)
                                ? 'bg-blue-50 text-blue-600'
                                : 'text-slate-600'"
                        >
                            {{ item.icon }} &nbsp; {{ item.label }}
                        </Link>
                    </div>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="w-full rounded-xl bg-rose-50 px-4 py-3 text-left text-sm font-bold text-rose-600"
                    >
                        ↪ Đăng xuất
                    </Link>
                </div>

                <!-- Flash messages -->
                <div
                    v-if="visibleSuccess || visibleError"
                    class="space-y-3 px-4 pt-5 sm:px-8"
                >
                    <div
                        v-if="visibleSuccess"
                        role="alert"
                        class="flex items-start justify-between gap-4 rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm text-emerald-700 shadow-sm"
                    >
                        <div class="flex items-start gap-3">
                            <span class="text-lg">✓</span>
                            <p class="font-semibold">{{ visibleSuccess }}</p>
                        </div>

                        <button
                            type="button"
                            @click="closeFlash"
                            class="shrink-0 rounded-lg px-2 text-lg text-emerald-600 transition hover:bg-emerald-100"
                            aria-label="Đóng thông báo thành công"
                        >
                            ×
                        </button>
                    </div>

                    <div
                        v-if="visibleError"
                        role="alert"
                        class="flex items-start justify-between gap-4 rounded-2xl border border-rose-100 bg-rose-50 px-5 py-4 text-sm text-rose-700 shadow-sm"
                    >
                        <div class="flex items-start gap-3">
                            <span class="text-lg">!</span>
                            <p class="font-semibold">{{ visibleError }}</p>
                        </div>

                        <button
                            type="button"
                            @click="closeFlash"
                            class="shrink-0 rounded-lg px-2 text-lg text-rose-600 transition hover:bg-rose-100"
                            aria-label="Đóng thông báo lỗi"
                        >
                            ×
                        </button>
                    </div>
                </div>

                <!-- Page heading -->
                <div v-if="$slots.header" class="px-4 pt-7 sm:px-8">
                    <div class="rounded-2xl border border-white bg-white px-5 py-5 shadow-sm sm:px-7">
                        <slot name="header" />
                    </div>
                </div>

                <!-- Page content -->
                <main class="flex-1 px-4 py-6 sm:px-8 sm:py-8">
                    <slot />
                </main>

                <!-- Footer -->
                <footer class="border-t border-slate-100 bg-white px-6 py-5 text-center text-xs text-slate-400">
                    © {{ new Date().getFullYear() }} EduExam · Hệ thống thi trắc nghiệm trực tuyến
                </footer>
            </div>
        </div>
    </div>
</template>
