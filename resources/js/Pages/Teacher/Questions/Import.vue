
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    preview: {
        type: Object,
        default: null,
    },
    subjects: {
        type: Array,
        default: () => [],
    },
    bloomLevels: {
        type: Array,
        default: () => [],
    },
});

// ==========================================
// FORM NHẬP EXCEL
// ==========================================
const excelForm = useForm({
    file: null,
});

// ==========================================
// FORM NHẬP WORD
// ==========================================
const wordForm = useForm({
    file: null,
});

// ==========================================
// FORM XÁC NHẬN NHẬP CHUNG EXCEL VÀ WORD
// ==========================================
const confirmForm = useForm({});

// ==========================================
// XỬ LÝ NHẬP EXCEL
// ==========================================
const uploadExcel = () => {
    if (!excelForm.file) return;

    excelForm.post(route('teacher.questions.import.preview'), {
        forceFormData: true,
        preserveScroll: true,
    });
};

// ==========================================
// XỬ LÝ NHẬP WORD
// ==========================================
const uploadWord = () => {
    if (!wordForm.file) return;

    wordForm.post(route('teacher.questions.import.word.preview'), {
        forceFormData: true,
        preserveScroll: true,
    });
};

// ==========================================
// XÁC NHẬN NHẬP CÂU HỎI
// ==========================================
const confirmImport = () => {
    if (!props.preview || props.preview.invalid > 0) {
        return;
    }

    const source = props.preview.source === 'word'
        ? 'Word'
        : 'Excel';

    if (!confirm(
        `Bạn có chắc chắn muốn nhập ${props.preview.valid} câu hỏi từ file ${source} vào ngân hàng câu hỏi?`
    )) {
        return;
    }

    confirmForm.post(route('teacher.questions.import.confirm'), {
        preserveScroll: true,
    });
};

// ==========================================
// HIỂN THỊ LOẠI CÂU HỎI
// ==========================================
const questionType = (type) => {
    return type === 'single_choice'
        ? 'Một đáp án'
        : 'Nhiều đáp án';
};
</script>

<template>
    <Head title="Nhập câu hỏi EduExam" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-bold text-slate-800">
                    Nhập câu hỏi
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Bổ sung câu hỏi vào ngân hàng bằng file Excel hoặc Word.
                </p>
            </div>
        </template>

        <div class="min-h-full bg-[#F8FAFF] py-8">
            <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- QUAY LẠI -->
                <div>
                    <Link
                        :href="route('teacher.questions.index')"
                        class="inline-flex items-center gap-2 rounded-xl border border-blue-100 bg-white px-4 py-2.5 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-50"
                    >
                        ← Quay lại ngân hàng câu hỏi
                    </Link>
                </div>

                <!-- TIÊU ĐỀ -->
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50 via-white to-violet-50 p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-3xl">
                            📚
                        </div>

                        <div>
                            <h1 class="text-xl font-bold text-slate-800 sm:text-2xl">
                                Nhập câu hỏi vào EduExam
                            </h1>

                            <p class="mt-2 text-sm leading-6 text-slate-500">
                                Thêm nhiều câu hỏi vào ngân hàng cùng lúc bằng Excel hoặc Word.
                                Hệ thống sẽ kiểm tra dữ liệu trước khi lưu.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- QUY TRÌNH -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

                    <div class="rounded-2xl border border-blue-100 bg-blue-50/70 p-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-100 font-bold text-blue-700">
                                1
                            </span>

                            <div>
                                <p class="font-semibold text-slate-800">
                                    Chuẩn bị file
                                </p>

                                <p class="text-xs text-slate-500">
                                    Excel hoặc Word
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-violet-100 bg-violet-50/70 p-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-100 font-bold text-violet-700">
                                2
                            </span>

                            <div>
                                <p class="font-semibold text-slate-800">
                                    Kiểm tra dữ liệu
                                </p>

                                <p class="text-xs text-slate-500">
                                    Xem trước câu hỏi
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 font-bold text-emerald-700">
                                3
                            </span>

                            <div>
                                <p class="font-semibold text-slate-800">
                                    Xác nhận nhập
                                </p>

                                <p class="text-xs text-slate-500">
                                    Lưu vào ngân hàng
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ================================== -->
                <!-- KHU VỰC NHẬP EXCEL -->
                <!-- ================================== -->
                <section class="overflow-hidden rounded-2xl border border-emerald-100 bg-white shadow-sm">

                    <div class="border-b border-emerald-100 bg-gradient-to-r from-emerald-50 to-white p-5 sm:p-6">
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-2xl">
                                📊
                            </div>

                            <div>
                                <h3 class="text-lg font-bold text-slate-800">
                                    Nhập câu hỏi từ Excel
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Phù hợp khi cần nhập số lượng lớn câu hỏi từ bảng tính.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-5 p-5 sm:p-6">

                        <!-- TẢI MẪU EXCEL -->
                        <div>
                            <h4 class="font-semibold text-slate-800">
                                1. Tải file Excel mẫu
                            </h4>

                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Sử dụng đúng cấu trúc file mẫu để hệ thống nhận diện môn học,
                                chương, Bloom, nội dung và đáp án.
                            </p>

                            <a
                                :href="route('teacher.questions.import.template')"
                                class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-600"
                            >
                                ⬇ Tải file Excel mẫu
                            </a>
                        </div>

                        <div class="border-t border-slate-100"></div>

                        <!-- UPLOAD EXCEL -->
                        <div>
                            <h4 class="font-semibold text-slate-800">
                                2. Tải file Excel lên
                            </h4>

                            <p class="mt-1 text-sm text-slate-500">
                                Hỗ trợ .xlsx, .xls. Dung lượng tối đa 5MB.
                            </p>

                            <form
                                @submit.prevent="uploadExcel"
                                class="mt-4 space-y-4"
                            >
                                <label class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/40 px-5 py-8 text-center transition hover:border-emerald-400 hover:bg-emerald-50">

                                    <span class="mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-3xl shadow-sm">
                                        📄
                                    </span>

                                    <span class="font-semibold text-slate-700">
                                        {{
                                            excelForm.file
                                                ? excelForm.file.name
                                                : 'Nhấn để chọn file Excel'
                                        }}
                                    </span>

                                    <span class="mt-2 text-xs text-slate-500">
                                        Định dạng .xlsx hoặc .xls · Tối đa 5MB
                                    </span>

                                    <input
                                        type="file"
                                        accept=".xlsx,.xls"
                                        class="sr-only"
                                        @change="excelForm.file = $event.target.files[0] || null"
                                    />
                                </label>

                                <p
                                    v-if="excelForm.errors.file"
                                    class="text-sm text-rose-600"
                                >
                                    {{ excelForm.errors.file }}
                                </p>

                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        :disabled="!excelForm.file || excelForm.processing"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-500 to-green-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:from-emerald-600 hover:to-green-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {{
                                            excelForm.processing
                                                ? 'Đang kiểm tra...'
                                                : 'Tải Excel lên và xem trước'
                                        }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>

                <!-- ================================== -->
                <!-- KHU VỰC NHẬP WORD -->
                <!-- ================================== -->
                <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">

                    <div class="border-b border-blue-100 bg-gradient-to-r from-blue-50 to-white p-5 sm:p-6">
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-2xl">
                                📝
                            </div>

                            <div>
                                <h3 class="text-lg font-bold text-slate-800">
                                    Nhập câu hỏi từ Word
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    Nhập nhiều câu hỏi từ tài liệu Word .docx.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-5 p-5 sm:p-6">

                        <!-- BƯỚC 1: TẢI FILE MẪU -->
                        <div>
                            <h4 class="font-semibold text-slate-800">
                                1. Tải file Word mẫu
                            </h4>

                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                File mẫu đã có hướng dẫn khai báo môn học, chương,
                                Bloom, câu hỏi, phương án và đáp án đúng.
                            </p>

                            <a
                                :href="route('teacher.questions.import.word-template')"
                                class="mt-4 inline-flex items-center gap-2 rounded-xl bg-blue-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-600"
                            >
                                ⬇ Tải file Word mẫu
                            </a>
                        </div>

                        <div class="border-t border-slate-100"></div>

                        <!-- HƯỚNG DẪN WORD -->
                        <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                            <h4 class="font-semibold text-blue-800">
                                📌 Quy tắc nhập câu hỏi
                            </h4>

                            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-slate-600">
                                <li>
                                    Khai báo mã môn học một lần ở đầu file,
                                    ví dụ: Môn học: CSDL01.
                                </li>

                                <li>
                                    Mỗi câu hỏi phải khai báo Chương bằng đúng tên chương trong EduExam.
                                </li>

                                <li>
                                    Mỗi câu hỏi phải khai báo Bloom bằng mã như REMEMBER,
                                    UNDERSTAND, APPLY.
                                </li>

                                <li>
                                    Đáp án đúng phải được in đậm, in nghiêng hoặc gạch chân.
                                </li>

                                <li>
                                    Có thể nhập nhiều chương và nhiều mức Bloom trong cùng một file.
                                </li>

                                <li>
                                    Giải thích câu hỏi không bắt buộc.
                                </li>
                            </ul>
                        </div>

                        <div class="border-t border-slate-100"></div>

                        <!-- BƯỚC 2: UPLOAD WORD -->
                        <div>
                            <h4 class="font-semibold text-slate-800">
                                2. Tải file Word lên
                            </h4>

                            <p class="mt-1 text-sm text-slate-500">
                                Chỉ hỗ trợ .docx, dung lượng tối đa 5MB.
                            </p>

                            <form
                                @submit.prevent="uploadWord"
                                class="mt-4 space-y-4"
                            >
                                <label class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-blue-200 bg-blue-50/40 px-5 py-8 text-center transition hover:border-blue-400 hover:bg-blue-50">

                                    <span class="mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-3xl shadow-sm">
                                        📃
                                    </span>

                                    <span class="font-semibold text-slate-700">
                                        {{
                                            wordForm.file
                                                ? wordForm.file.name
                                                : 'Nhấn để chọn file Word'
                                        }}
                                    </span>

                                    <span class="mt-2 text-xs text-slate-500">
                                        Định dạng .docx · Tối đa 5MB
                                    </span>

                                    <input
                                        type="file"
                                        accept=".docx"
                                        class="sr-only"
                                        @change="wordForm.file = $event.target.files[0] || null"
                                    />
                                </label>

                                <p
                                    v-if="wordForm.errors.file"
                                    class="text-sm text-rose-600"
                                >
                                    {{ wordForm.errors.file }}
                                </p>

                                <div class="flex justify-end">
                                    <button
                                        type="submit"
                                        :disabled="!wordForm.file || wordForm.processing"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-500 to-violet-500 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:from-blue-600 hover:to-violet-600 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {{
                                            wordForm.processing
                                                ? 'Đang đọc file Word...'
                                                : 'Tải Word lên và xem trước'
                                        }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>

                <!-- ================================== -->
                <!-- KẾT QUẢ XEM TRƯỚC EXCEL / WORD -->
                <!-- ================================== -->
                <section
                    v-if="preview"
                    class="space-y-5 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6"
                >
                    <div class="flex items-center gap-4 border-b border-slate-100 pb-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-xl">
                            🔍
                        </div>

                        <div>
                            <h3 class="font-bold text-slate-800">
                                Kết quả kiểm tra dữ liệu
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Nguồn dữ liệu:

                                <span class="font-semibold text-blue-600">
                                    {{ preview.source === 'word' ? 'File Word' : 'File Excel' }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- THỐNG KÊ -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

                        <div class="rounded-2xl border border-blue-100 bg-blue-50 p-4">
                            <p class="text-sm font-medium text-blue-700">
                                Tổng số câu hỏi
                            </p>

                            <p class="mt-2 text-3xl font-bold text-blue-800">
                                {{ preview.total }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                            <p class="text-sm font-medium text-emerald-700">
                                Hợp lệ
                            </p>

                            <p class="mt-2 text-3xl font-bold text-emerald-700">
                                {{ preview.valid }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                            <p class="text-sm font-medium text-rose-700">
                                Không hợp lệ
                            </p>

                            <p class="mt-2 text-3xl font-bold text-rose-700">
                                {{ preview.invalid }}
                            </p>
                        </div>
                    </div>

                    <!-- BẢNG XEM TRƯỚC -->
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full min-w-[850px] border-collapse text-left text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="border-b border-slate-200 px-4 py-3 font-semibold text-slate-700">
                                        Dòng
                                    </th>

                                    <th class="border-b border-slate-200 px-4 py-3 font-semibold text-slate-700">
                                        Nội dung câu hỏi
                                    </th>

                                    <th class="border-b border-slate-200 px-4 py-3 font-semibold text-slate-700">
                                        Loại câu hỏi
                                    </th>

                                    <th class="border-b border-slate-200 px-4 py-3 font-semibold text-slate-700">
                                        Đáp án đúng
                                    </th>

                                    <th class="border-b border-slate-200 px-4 py-3 font-semibold text-slate-700">
                                        Trạng thái
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="row in preview.rows"
                                    :key="row.row_number"
                                    class="align-top transition hover:bg-slate-50/70"
                                >
                                    <td class="px-4 py-4 font-semibold text-slate-600">
                                        {{ row.row_number }}
                                    </td>

                                    <td class="px-4 py-4">
                                        <div class="min-w-48 whitespace-pre-wrap leading-6 text-slate-700">
                                            {{ row.content }}
                                        </div>

                                        <ul
                                            v-if="row.errors?.length"
                                            class="mt-3 list-disc space-y-1 rounded-lg bg-rose-50 p-3 pl-7 text-xs leading-5 text-rose-600"
                                        >
                                            <li
                                                v-for="(error, index) in row.errors"
                                                :key="index"
                                            >
                                                {{ error }}
                                            </li>
                                        </ul>
                                    </td>

                                    <td class="px-4 py-4 text-slate-600">
                                        {{ questionType(row.type) }}
                                    </td>

                                    <td class="px-4 py-4 text-slate-600">
                                        {{ row.correct_answers }}
                                    </td>

                                    <td class="px-4 py-4">
                                        <span
                                            v-if="row.valid"
                                            class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700"
                                        >
                                            Hợp lệ
                                        </span>

                                        <span
                                            v-else
                                            class="inline-flex rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-700"
                                        >
                                            Lỗi dữ liệu
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- THÔNG BÁO LỖI -->
                    <div
                        v-if="preview.invalid > 0"
                        class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm leading-6 text-rose-700"
                    >
                        <p class="font-bold">
                            ⚠ File chưa thể nhập
                        </p>

                        <p class="mt-1">
                            File còn {{ preview.invalid }} câu hỏi không hợp lệ.
                            Vui lòng sửa dữ liệu và tải lên lại.
                        </p>
                    </div>

                    <!-- THÔNG BÁO HỢP LỆ -->
                    <div
                        v-else
                        class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-700"
                    >
                        <p class="font-bold">
                            ✓ Dữ liệu đã hợp lệ
                        </p>

                        <p class="mt-1">
                            Tất cả câu hỏi đều hợp lệ.
                            Bạn có thể xác nhận nhập vào ngân hàng câu hỏi.
                        </p>
                    </div>

                    <!-- XÁC NHẬN NHẬP -->
                    <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">

                        <p class="text-sm text-slate-500">
                            {{
                                preview.invalid > 0
                                    ? 'Hãy sửa các dòng lỗi trước khi nhập.'
                                    : `Sẵn sàng nhập ${preview.valid} câu hỏi vào hệ thống.`
                            }}
                        </p>

                        <button
                            type="button"
                            @click="confirmImport"
                            :disabled="
                                preview.invalid > 0 ||
                                confirmForm.processing
                            "
                            class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-emerald-500 to-green-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:from-emerald-600 hover:to-green-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{
                                confirmForm.processing
                                    ? 'Đang nhập...'
                                    : `✓ Xác nhận nhập ${preview.valid} câu hỏi`
                            }}
                        </button>
                    </div>
                </section>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
