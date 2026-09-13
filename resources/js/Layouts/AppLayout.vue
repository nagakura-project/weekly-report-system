<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => page.props.auth.is_admin);
const flash = computed(() => page.props.flash ?? {});

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-3">
                <a href="/" class="text-lg font-semibold text-slate-900">週報システム</a>

                <div class="flex items-center gap-4 text-sm">
                    <span class="text-slate-600">
                        {{ user?.department_name }}
                        <span class="font-medium text-slate-900">{{ user?.name }}</span>
                        <span
                            v-if="isAdmin"
                            class="ml-1 rounded bg-slate-800 px-1.5 py-0.5 text-xs text-white"
                        >管理者</span>
                    </span>
                    <a href="/password/edit" class="text-slate-600 hover:text-slate-900">パスワード変更</a>
                    <button
                        type="button"
                        class="rounded border border-slate-300 px-3 py-1 text-slate-700 hover:bg-slate-100"
                        @click="logout"
                    >
                        ログアウト
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-6 py-8">
            <div v-if="flash.success" class="mb-6 rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ flash.success }}
            </div>
            <div v-if="flash.error" class="mb-6 rounded border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ flash.error }}
            </div>

            <h1 v-if="title" class="mb-6 text-2xl font-semibold text-slate-900">{{ title }}</h1>

            <slot />
        </main>
    </div>
</template>
