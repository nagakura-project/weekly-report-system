<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    laravelVersion: { type: String, required: true },
    phpVersion: { type: String, required: true },
});
</script>

<template>
    <Head title="セットアップ確認" />

    <main class="min-h-screen flex items-center justify-center p-6">
        <div class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-xs font-semibold tracking-widest text-indigo-600 uppercase">
                Setup check
            </p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">週報システム</h1>
            <p class="mt-3 text-sm text-slate-600">
                Laravel + Inertia + Vue 3 の基盤が正しく動作しています。
            </p>

            <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-slate-500">Laravel</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ laravelVersion }}</dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-4">
                    <dt class="text-slate-500">PHP</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ phpVersion }}</dd>
                </div>
            </dl>
        </div>
    </main>
</template>
