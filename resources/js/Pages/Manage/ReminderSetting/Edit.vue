<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    setting: { type: Object, required: true },
});

const form = useForm({
    is_enabled: props.setting.is_enabled,
    send_time: props.setting.send_time,
});

const submit = () => {
    form.put('/manage/reminder-settings');
};
</script>

<template>
    <Head title="リマインド設定" />

    <AppLayout title="リマインド設定">
        <form class="max-w-xl space-y-6 rounded-lg border border-slate-200 bg-white p-6" @submit.prevent="submit">
            <div>
                <span class="mb-2 block text-sm font-medium text-slate-700">
                    リマインド送信 <span class="text-rose-600">※必須</span>
                </span>
                <div class="flex gap-5">
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.is_enabled" type="radio" :value="true" />
                        有効
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.is_enabled" type="radio" :value="false" />
                        無効
                    </label>
                </div>
                <p v-if="form.errors.is_enabled" class="mt-1 text-sm text-rose-600">
                    {{ form.errors.is_enabled }}
                </p>
            </div>

            <div>
                <label for="send_time" class="mb-1 block text-sm font-medium text-slate-700">
                    送信時刻 <span class="text-rose-600">※必須</span>
                </label>
                <input
                    id="send_time"
                    v-model="form.send_time"
                    type="time"
                    class="rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                />
                <p v-if="form.errors.send_time" class="mt-1 text-sm text-rose-600">
                    {{ form.errors.send_time }}
                </p>
            </div>

            <div class="rounded border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                <p>提出期限を過ぎても週報を提出していない利用者に対して、設定した時刻にリマインドメールを1回だけ送信します。</p>
                <p class="mt-1">同じ対象週について二度送信することはありません。</p>
                <p class="mt-1">件名と本文は変更できません。</p>
                <p class="mt-1">状態が「停止」の利用者は送信対象から除かれます。</p>
            </div>

            <div class="flex gap-3 border-t border-slate-200 pt-5">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50"
                >
                    保存する
                </button>
                <a
                    href="/"
                    class="ml-auto rounded border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                >
                    戻る
                </a>
            </div>
        </form>
    </AppLayout>
</template>
