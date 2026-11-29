
<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const form = useForm({
    name: '',
    email: '',
    role: 'student',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Đăng ký tài khoản | EduExam" />

        <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#F8FAFF] px-4 py-10 sm:px-6 lg:px-8">

            <!-- Background decoration -->
            <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-[#DCEBFF] opacity-60 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-20 h-80 w-80 rounded-full bg-[#F5DFFF] opacity-60 blur-3xl"></div>
            <div class="pointer-events-none absolute right-1/4 top-1/4 h-48 w-48 rounded-full bg-[#D8F8EC] opacity-50 blur-3xl"></div>

            <div class="relative z-10 w-full max-w-[560px]">

                <!-- Brand -->
                <div class="mb-7 text-center">
                    <Link :href="route('login')" class="inline-flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-[#78AFFF] to-[#A78BFA] text-white shadow-lg shadow-blue-200/60">
                            <svg viewBox="0 0 24 24" fill="none" class="h-7 w-7" stroke="currentColor" stroke-width="1.8">
                                <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Z" stroke-linejoin="round"/>
                                <path d="M4 5.5V21M8 7h8M8 11h7" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <span class="text-3xl font-extrabold tracking-tight text-[#263858]">
                            Edu<span class="text-[#789FF5]">Exam</span>
                        </span>
                    </Link>

                    <p class="mt-3 text-sm font-medium text-slate-500">
                        Nền tảng thi trắc nghiệm trực tuyến
                    </p>
                </div>

                <!-- Register card -->
                <div class="rounded-[28px] border border-white/80 bg-white/90 p-6 shadow-[0_20px_70px_rgba(112,137,190,0.13)] backdrop-blur-xl sm:p-9">

                    <div class="mb-7 text-center">
                        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F0EBFF] text-[#9274E8]">
                            <svg viewBox="0 0 24 24" fill="none" class="h-7 w-7" stroke="currentColor" stroke-width="1.8">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 8v6M17 11h6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>

                        <h1 class="text-2xl font-extrabold tracking-tight text-[#263858] sm:text-[28px]">
                            Tạo tài khoản mới
                        </h1>
                        <p class="mt-2 text-sm leading-6 text-slate-500">
                            Tham gia EduExam để bắt đầu hành trình học tập và kiểm tra trực tuyến.
                        </p>
                    </div>

                    <form @submit.prevent="submit" class="space-y-5">

                        <!-- Name -->
                        <div>
                            <label for="name" class="mb-2 block text-sm font-semibold text-[#40516D]">
                                Họ và tên
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                required
                                autofocus
                                autocomplete="name"
                                placeholder="Nhập họ và tên của bạn"
                                class="w-full rounded-xl border border-slate-200 bg-[#FAFBFF] px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#91B5FF] focus:bg-white focus:ring-4 focus:ring-[#E8F0FF]"
                            />
                            <InputError class="mt-2" :message="form.errors.name" />
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="email" class="mb-2 block text-sm font-semibold text-[#40516D]">
                                Địa chỉ email
                            </label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="username"
                                placeholder="example@email.com"
                                class="w-full rounded-xl border border-slate-200 bg-[#FAFBFF] px-4 py-3 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#91B5FF] focus:bg-white focus:ring-4 focus:ring-[#E8F0FF]"
                            />
                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>

                        <!-- Role -->
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-[#40516D]">
                                Bạn muốn đăng ký với vai trò nào?
                            </label>

                            <div class="grid grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    @click="form.role = 'student'"
                                    :class="form.role === 'student'
                                        ? 'border-[#91B5FF] bg-[#EFF5FF] ring-2 ring-[#DCE9FF]'
                                        : 'border-slate-200 bg-white hover:border-blue-200 hover:bg-slate-50'"
                                    class="rounded-2xl border p-4 text-left transition"
                                >
                                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-[#DCEBFF] text-[#5689E8]">
                                        <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                                            <path d="M2 10 12 5l10 5-10 5-10-5Z" stroke-linejoin="round"/>
                                            <path d="M6 12v5c3.5 3 8.5 3 12 0v-5M22 10v6" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                    <p class="text-sm font-bold text-[#344766]">Sinh viên</p>
                                    <p class="mt-1 text-xs text-slate-500">Tham gia các kỳ thi</p>
                                    <div v-if="form.role === 'student'" class="mt-2 text-xs font-semibold text-[#5689E8]">
                                        ✓ Đã chọn
                                    </div>
                                </button>

                                <button
                                    type="button"
                                    @click="form.role = 'teacher'"
                                    :class="form.role === 'teacher'
                                        ? 'border-[#B6A2F5] bg-[#F5F1FF] ring-2 ring-[#E9E1FF]'
                                        : 'border-slate-200 bg-white hover:border-purple-200 hover:bg-slate-50'"
                                    class="rounded-2xl border p-4 text-left transition"
                                >
                                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE5FF] text-[#9674E8]">
                                        <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                                            <path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-3h4v3" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                    <p class="text-sm font-bold text-[#344766]">Giảng viên</p>
                                    <p class="mt-1 text-xs text-slate-500">Quản lý môn học, đề thi</p>
                                    <div v-if="form.role === 'teacher'" class="mt-2 text-xs font-semibold text-[#9674E8]">
                                        ✓ Đã chọn
                                    </div>
                                </button>
                            </div>

                            <InputError class="mt-2" :message="form.errors.role" />

                            <div v-if="form.role === 'teacher'" class="mt-3 flex gap-2 rounded-xl border border-[#F5DDAA] bg-[#FFFAED] p-3 text-xs leading-5 text-[#98712A]">
                                <span class="text-base">ℹ️</span>
                                <p>Tài khoản giảng viên cần được Admin phê duyệt trước khi sử dụng các chức năng giảng viên.</p>
                            </div>

                            <div v-else class="mt-3 flex gap-2 rounded-xl border border-[#C9EFDF] bg-[#F0FBF6] p-3 text-xs leading-5 text-[#39866A]">
                                <span class="text-base">✓</span>
                                <p>Tài khoản sinh viên được kích hoạt ngay sau khi đăng ký thành công.</p>
                            </div>
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold text-[#40516D]">
                                Mật khẩu
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Nhập mật khẩu"
                                    class="w-full rounded-xl border border-slate-200 bg-[#FAFBFF] px-4 py-3 pr-12 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#91B5FF] focus:bg-white focus:ring-4 focus:ring-[#E8F0FF]"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-[#789FF5]"
                                    :aria-label="showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
                                >
                                    <svg v-if="!showPassword" viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg v-else viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                                        <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11 11 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.2 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.3 3.3-.7"/>
                                    </svg>
                                </button>
                            </div>
                            <InputError class="mt-2" :message="form.errors.password" />
                        </div>

                        <!-- Confirm password -->
                        <div>
                            <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-[#40516D]">
                                Xác nhận mật khẩu
                            </label>
                            <div class="relative">
                                <input
                                    id="password_confirmation"
                                    v-model="form.password_confirmation"
                                    :type="showPasswordConfirmation ? 'text' : 'password'"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Nhập lại mật khẩu"
                                    class="w-full rounded-xl border border-slate-200 bg-[#FAFBFF] px-4 py-3 pr-12 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-[#91B5FF] focus:bg-white focus:ring-4 focus:ring-[#E8F0FF]"
                                />
                                <button
                                    type="button"
                                    @click="showPasswordConfirmation = !showPasswordConfirmation"
                                    class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-[#789FF5]"
                                    :aria-label="showPasswordConfirmation ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
                                >
                                    <svg v-if="!showPasswordConfirmation" viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg v-else viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                                        <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11 11 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.2 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.3 3.3-.7"/>
                                    </svg>
                                </button>
                            </div>
                            <InputError class="mt-2" :message="form.errors.password_confirmation" />
                        </div>

                        <!-- Submit -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#79A9F8] via-[#9298F5] to-[#B18BEF] px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#A5B5F5]/30 transition duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#A5B5F5]/40 focus:outline-none focus:ring-4 focus:ring-[#E4E8FF] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg v-if="form.processing" class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"/>
                            </svg>
                            {{ form.processing ? 'Đang tạo tài khoản...' : 'Tạo tài khoản EduExam' }}
                            <span v-if="!form.processing">→</span>
                        </button>
                    </form>

                    <!-- Login link -->
                    <div class="mt-7 border-t border-slate-100 pt-6 text-center">
                        <p class="text-sm text-slate-500">
                            Bạn đã có tài khoản?
                            <Link :href="route('login')" class="ml-1 font-bold text-[#7898E8] transition hover:text-[#9274E8]">
                                Đăng nhập ngay
                            </Link>
                        </p>
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-slate-400">
                    © {{ new Date().getFullYear() }} EduExam. Nền tảng thi trực tuyến.
                </p>
            </div>
        </div>
    </GuestLayout>
</template>
