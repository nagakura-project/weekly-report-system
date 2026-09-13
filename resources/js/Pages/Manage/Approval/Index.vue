<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    rows: { type: Object, required: true },
    conditions: { type: Object, required: true },
    status_options: { type: Array, default: () => [] },
    period_options: { type: Array, default: () => [] },
    department_options: { type: Array, default: () => [] },
});

const status = ref(props.conditions.status ?? 'submitted');
const weeklyPeriodId = ref(props.conditions.weekly_period_id ?? '');
const departmentId = ref(props.conditions.department_id ?? '');
const userName = ref(props.conditions.user_name ?? '');

const search = () => {
    router.get('/manage/approvals', {
        status: status.value,
        weekly_period_id: weeklyPeriodId.value,
        department_id: departmentId.value,
        user_name: userName.value,
    }, { preserveState: true, replace: true });
};

const clear = () => {
    status.value = 'submitted';
    weeklyPeriodId.value = '';
    departmentId.value = '';
    userName.value = '';
    search();
};

const statusClass = (label) => {
    const map = {
        提出済み: 'bg-sky-100 text-sky-800',
        承認済み: 'bg-emerald-100 text-emerald-800',
    };
    return map[label] ?? 'bg-slate-100 text-slate-700';
};
</script>

<template>
    <Head title="承認待ち一覧" />

    <AppLayout title="承認待ち一覧">
        <!-- 検索条件 -->
        <div class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4">
            <div>
                <label class="mb-1 block text-xs text-slate-500">状態</label>
                <select v-model="status" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    <option v-for="option in status_options" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">対象週</label>
                <select v-model="weeklyPeriodId" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">すべて</option>
                    <option v-for="option in period_options" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">部署</label>
                <select v-model="departmentId" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">すべて</option>
                    <option v-for="option in department_options" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">提出者</label>
                <input
                    v-model="userName"
                    type="text"
                    class="rounded border border-slate-300 px-3 py-1.5 text-sm"
                    @keyup.enter="search"
                />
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
        </div>

        <!-- 一覧 -->
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-left text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">提出者</th>
                        <th class="px-4 py-3 font-medium">部署</th>
                        <th class="px-4 py-3 font-medium">対象週</th>
                        <th class="px-4 py-3 font-medium">状態</th>
                        <th class="px-4 py-3 font-medium">提出日時</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows.data" :key="row.id" class="border-b border-slate-100 last:border-0">
                        <td class="px-4 py-3 font-medium text-slate-900">{{ row.user_name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ row.department_name }}</td>
                        <td class="px-4 py-3 text-slate-900">{{ row.period_label }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded px-2 py-0.5 text-xs" :class="statusClass(row.status_label)">
                                {{ row.status_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ row.submitted_at ?? '―' }}
                            <span v-if="row.is_late" class="ml-2 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">
                                遅延
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a
                                :href="`/manage/approvals/${row.id}`"
                                class="rounded border border-slate-300 px-3 py-1 text-xs text-slate-700 hover:bg-slate-50"
                            >
                                確認
                            </a>
                        </td>
                    </tr>
                    <tr v-if="rows.data.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">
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
