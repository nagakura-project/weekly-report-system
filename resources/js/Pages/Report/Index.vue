<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({
    rows: { type: Object, required: true },
    conditions: { type: Object, required: true },
    status_options: { type: Array, default: () => [] },
    month_options: { type: Array, default: () => [] },
});

const month = ref(props.conditions.month ?? '');
const status = ref(props.conditions.status ?? '');

const search = () => {
    router.get('/reports', { month: month.value, status: status.value }, {
        preserveState: true,
        replace: true,
    });
};

const clear = () => {
    month.value = '';
    status.value = '';
    search();
};

const statusClass = (label) => {
    const map = {
        未提出: 'bg-slate-100 text-slate-700',
        下書き: 'bg-slate-100 text-slate-700',
        提出済み: 'bg-sky-100 text-sky-800',
        承認済み: 'bg-emerald-100 text-emerald-800',
        差し戻し: 'bg-orange-100 text-orange-800',
    };
    return map[label] ?? 'bg-slate-100 text-slate-700';
};
</script>

<template>
    <Head title="週報一覧" />

    <AppLayout title="週報一覧">
        <!-- 検索条件 -->
        <div class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4">
            <div>
                <label class="mb-1 block text-xs text-slate-500">対象週</label>
                <select v-model="month" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">すべて</option>
                    <option v-for="option in month_options" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">状態</label>
                <select v-model="status" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">すべて</option>
                    <option v-for="option in status_options" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <button
                type="button"
                class="rounded bg-slate-800 px-4 py-1.5 text-sm text-white hover:bg-slate-700"
                @click="search"
            >
                検索
            </button>
            <button
                type="button"
                class="rounded border border-slate-300 px-4 py-1.5 text-sm text-slate-700 hover:bg-slate-50"
                @click="clear"
            >
                クリア
            </button>

            <a
                href="/reports/create"
                class="ml-auto rounded bg-slate-800 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-700"
            >
                新規作成
            </a>
        </div>

        <!-- 一覧 -->
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-left text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">対象週</th>
                        <th class="px-4 py-3 font-medium">状態</th>
                        <th class="px-4 py-3 font-medium">提出日時</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows.data" :key="row.period_id" class="border-b border-slate-100 last:border-0">
                        <td class="px-4 py-3 text-slate-900">{{ row.period_label }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded px-2 py-0.5 text-xs" :class="statusClass(row.status_label)">
                                {{ row.status_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            <span v-if="row.submitted_at">{{ row.submitted_at }}</span>
                            <span v-else>―</span>
                            <span v-if="row.is_late" class="ml-2 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">
                                遅延
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a
                                :href="row.action_url"
                                class="rounded border border-slate-300 px-3 py-1 text-xs text-slate-700 hover:bg-slate-50"
                            >
                                {{ row.action_label }}
                            </a>
                        </td>
                    </tr>
                    <tr v-if="rows.data.length === 0">
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                            該当する週報がありません。
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ページネーション -->
        <div v-if="rows.last_page > 1" class="mt-4 flex justify-center gap-1">
            <component
                :is="link.url ? 'a' : 'span'"
                v-for="(link, index) in rows.links"
                :key="index"
                :href="link.url"
                class="rounded border px-3 py-1 text-sm"
                :class="link.active
                    ? 'border-slate-800 bg-slate-800 text-white'
                    : link.url
                        ? 'border-slate-300 text-slate-700 hover:bg-slate-50'
                        : 'border-slate-200 text-slate-300'"
                v-html="link.label"
            />
        </div>
    </AppLayout>
</template>
