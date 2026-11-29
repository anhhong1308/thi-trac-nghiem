
<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Đăng nhập | EduExam" />

        <div class="grid min-h-screen lg:grid-cols-2">

            <!-- Khu vực giới thiệu -->
            <section class="relative hidden overflow-hidden bg-gradient-to-br from-[#DCEBFF] via-[#E9E5FF] to-[#FCE5F1] px-12 py-12 lg:flex lg:flex-col lg:justify-between xl:px-20">

                <!-- Họa tiết nền -->
                <div class="absolute -left-24 top-20 h-72 w-72 rounded-full bg-blue-300/20 blur-3xl"></div>
                <div class="absolute -bottom-20 right-0 h-80 w-80 rounded-full bg-pink-300/30 blur-3xl"></div>
                <div class="absolute right-20 top-10 h-40 w-40 rounded-full bg-purple-300/20 blur-2xl"></div>

                <!-- Logo -->
                <Link href="/" class="relative z-10 flex w-fit items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-500 to-violet-500 text-2xl font-extrabold text-white shadow-lg shadow-blue-200">
                        E
                    </div>

                    <div>
                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-800">
                            Edu<span class="text-blue-600">Exam</span>
                        </h1>
                        <p class="text-[10px] font-bold uppercase tracking-[2px] text-slate-500">
                            Online Examination System
                        </p>
                    </div>
                </Link>

                <!-- Nội dung giới thiệu -->
                <div class="relative z-10 my-12 max-w-xl">
                    <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-white/70 bg-white/60 px-4 py-2 text-xs font-bold text-blue-700 shadow-sm backdrop-blur">
                        <span class="h-2 w-2 rounded-full bg-green-400"></span>
                        Nền tảng thi trực tuyến thông minh
                    </div>

                    <h2 class="text-4xl font-extrabold leading-tight tracking-tight text-slate-800 xl:text-5xl">
                        Học tập chủ động,
                        <span class="block bg-gradient-to-r from-blue-600 via-violet-600 to-pink-500 bg-clip-text text-transparent">
                            kiểm tra dễ dàng.
                        </span>
                    </h2>

                    <p class="mt-6 max-w-lg text-base leading-8 text-slate-600">
                        EduExam đồng hành cùng giảng viên và sinh viên trong
                        quá trình xây dựng ngân hàng câu hỏi, tổ chức kỳ thi
                        và đánh giá kết quả học tập.
                    </p>

                    <!-- Minh họa -->
                    <div class="relative mt-12 flex min-h-[245px] items-center justify-center">
                        <div class="absolute h-56 w-56 rounded-full bg-white/40"></div>
                        <div class="absolute h-44 w-44 rounded-full border border-white/70"></div>

                        <div class="relative w-full max-w-sm rounded-3xl border border-white/80 bg-white/75 p-6 shadow-2xl shadow-indigo-200/50 backdrop-blur-xl">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-semibold text-slate-400">BÀI KIỂM TRA</p>
                                    <p class="mt-1 text-lg font-extrabold text-slate-800">Cơ sở dữ liệu</p>
                                </div>
                                <div class="rounded-xl bg-blue-100 px-3 py-2 text-xl">📝</div>
                            </div>

                            <div class="mt-6 space-y-3">
                                <div class="flex items-center gap-3 rounded-xl bg-blue-50 p-3">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-500 text-sm font-bold text-white">1</span>
                                    <div class="h-2 flex-1 rounded-full bg-blue-200"></div>
                                    <span class="text-xs font-bold text-blue-600">Hoàn thành</span>
                                </div>

                                <div class="flex items-center gap-3 rounded-xl bg-purple-50 p-3">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-400 text-sm font-bold text-white">2</span>
                                    <div class="h-2 flex-1 rounded-full bg-purple-200"></div>
                                    <span class="text-xs font-bold text-purple-600">Đang làm</span>
                                </div>

                                <div class="flex items-center gap-3 rounded-xl bg-pink-50 p-3">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-pink-400 text-sm font-bold text-white">3</span>
                                    <div class="h-2 flex-1 rounded-full bg-pink-200"></div>
                                    <span class="text-xs font-bold text-pink-600">Chưa làm</span>
                                </div>
                            </div>
                        </div>

                        <div class="absolute -right-1 top-2 rounded-2xl border border-white bg-white px-4 py-3 shadow-lg">
                            <span class="text-xl">🎓</span>
                            <span class="ml-2 text-xs font-bold text-slate-700">Học tập</span>
                        </div>

                        <div class="absolute -left-2 bottom-2 rounded-2xl border border-white bg-white px-4 py-3 shadow-lg">
                            <span class="text-xl">✨</span>
                            <span class="ml-2 text-xs font-bold text-slate-700">Đánh giá</span>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 flex items-center justify-between text-xs font-medium text-slate-500">
                    <span>© {{ new Date().getFullYear() }} EduExam</span>
                    <span>Học tập · Kiểm tra · Đánh giá</span>
                </div>
            </section>

            <!-- Khu vực đăng nhập -->
            <section class="flex min-h-screen items-center justify-center bg-[#FAFBFF] px-5 py-10 sm:px-10">
                <div class="w-full max-w-md">

                    <!-- Logo trên mobile -->
                    <Link href="/" class="mb-10 flex items-center gap-3 lg:hidden">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-500 to-violet-500 text-xl font-extrabold text-white shadow-lg">
                            E
                        </div>
                        <h1 class="text-2xl font-extrabold text-slate-800">
                            Edu<span class="text-blue-600">Exam</span>
                        </h1>
                    </Link>

                    <div class="mb-8">
                        <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-100 to-purple-100 text-3xl">
                            👋
                        </div>

                        <p class="text-sm font-bold uppercase tracking-widest text-blue-500">
                            Chào mừng trở lại
                        </p>

                        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-800">
                            Đăng nhập
                        </h2>

                        <p class="mt-3 text-sm leading-6 text-slate-500">
                            Đăng nhập vào tài khoản EduExam để tiếp tục
                            hành trình học tập và kiểm tra của bạn.
                        </p>
                    </div>

                    <!-- Thông báo -->
                    <div
                        v-if="status"
                        class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700"
                    >
                        {{ status }}
                    </div>

                    <form @submit.prevent="submit" class="space-y-5">

                        <!-- Email -->
                        <div>
                            <label for="email" class="mb-2 block text-sm font-bold text-slate-700">
                                Địa chỉ Email
                            </label>

                            <div class="relative">
                                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg text-blue-400">
                                    ✉
                                </span>

                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="Nhập email của bạn"
                                    class="w-full rounded-xl border border-slate-200 bg-white py-3.5 pl-12 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:ring-4 focus:ring-blue-100"
                                />
                            </div>

                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>

                        <!-- Mật khẩu -->
                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <label for="password" class="text-sm font-bold text-slate-700">
                                    Mật khẩu
                                </label>

                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="text-xs font-semibold text-blue-600 transition hover:text-purple-600"
                                >
                                    Quên mật khẩu?
                                </Link>
                            </div>

                            <div class="relative">
                                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lg text-purple-400">
                                    🔒
                                </span>

                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Nhập mật khẩu"
                                    class="w-full rounded-xl border border-slate-200 bg-white py-3.5 pl-12 pr-14 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-purple-400 focus:ring-4 focus:ring-purple-100"
                                />

                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400 hover:text-blue-600"
                                >
                                    {{ showPassword ? 'Ẩn' : 'Hiện' }}
                                </button>
                            </div>

                            <InputError class="mt-2" :message="form.errors.password" />
                        </div>

                        <!-- Ghi nhớ -->
                        <div class="flex items-center">
                            <input
                                id="remember"
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-400"
                            />
                            <label for="remember" class="ml-2 text-sm text-slate-500">
                                Ghi nhớ đăng nhập
                            </label>
                        </div>

                        <!-- Nút đăng nhập -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500 px-5 py-4 text-sm font-bold text-white shadow-lg shadow-blue-200 transition duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-indigo-200 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span>{{ form.processing ? 'Đang đăng nhập...' : 'Đăng nhập vào EduExam' }}</span>
                            <span v-if="!form.processing">→</span>
                        </button>
                    </form>

                    <!-- Đăng ký -->
                    <div class="mt-8 text-center text-sm text-slate-500">
                        Bạn chưa có tài khoản?
                        <Link
                            v-if="route().has('register')"
                            :href="route('register')"
                            class="ml-1 font-bold text-blue-600 transition hover:text-purple-600"
                        >
                            Đăng ký ngay
                        </Link>
                    </div>

                    <div class="mt-10 border-t border-slate-100 pt-6 text-center">
                        <p class="text-xs leading-6 text-slate-400">
                            Bằng việc đăng nhập, bạn đang truy cập hệ thống
                            thi trắc nghiệm trực tuyến EduExam.
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </GuestLayout>
</template>
