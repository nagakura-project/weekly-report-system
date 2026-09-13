<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.put('/password', {
        onSuccess: () => form.reset(),
        onError: () => form.reset('current_password', 'password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="パスワード変更" />

    <AppLayout title="パスワード変更">
        <form class="max-w-md space-y-5 rounded-lg border border-slate-200 bg-white p-6" @submit.prevent="submit">
            <div>
                <label for="current_password" class="mb-1 block text-sm font-medium text-slate-700">
                    現在のパスワード <span class="text-rose-600">※必須</span>
                </label>
                <input
                    id="current_password"
                    v-model="form.current_password"
                    type="password"
                    autocomplete="current-password"
                    class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                />
                <p v-if="form.errors.current_password" class="mt-1 text-sm text-rose-600">
                    {{ form.errors.current_password }}
                </p>
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
                    新しいパスワード <span class="text-rose-600">※必須</span>
                </label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                />
                <p class="mt-1 text-xs text-slate-500">8文字以上で入力してください。</p>
                <p v-if="form.errors.password" class="mt-1 text-sm text-rose-600">
                    {{ form.errors.password }}
                </p>
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">
                    新しいパスワード（確認） <span class="text-rose-600">※必須</span>
                </label>
                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                />
            </div>

            <div class="flex gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50"
                >
                    変更する
                </button>
                <a
                    href="/"
                    class="rounded border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                >
                    戻る
                </a>
            </div>
        </form>
    </AppLayout>
</template>
