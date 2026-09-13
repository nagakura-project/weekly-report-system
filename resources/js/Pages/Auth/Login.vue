<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="ログイン" />

    <div class="flex min-h-screen items-center justify-center bg-slate-100 px-4">
        <div class="w-full max-w-sm rounded-lg border border-slate-200 bg-white p-8 shadow-sm">
            <h1 class="mb-8 text-center text-xl font-semibold text-slate-900">週報システム</h1>

            <form class="space-y-5" @submit.prevent="submit">
                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">
                        メールアドレス
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="username"
                        autofocus
                        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
                        パスワード
                    </label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p v-if="form.errors.password" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input v-model="form.remember" type="checkbox" class="rounded border-slate-300" />
                    ログイン状態を保持する
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded bg-slate-800 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50"
                >
                    ログイン
                </button>
            </form>
        </div>
    </div>
</template>
