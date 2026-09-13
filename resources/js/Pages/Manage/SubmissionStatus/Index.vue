<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    periods: { type: Array, default: () => [] },
    rows: { type: Array, default: () => [] },
    conditions: { type: Object, required: true },
    week_count_options: { type: Array, default: () => [] },
    department_options: { type: Array, default: () => [] },
});

const weekCount = ref(props.conditions.week_count ?? 8);
const departmentId = ref(props.conditions.department_id ?? '');

const search = () => {
    router.get('/manage/submission-status', {
        week_count: weekCount.value,
        department_id: departmentId.value,
    }, { preserveState: true, replace: true });
};

const cellClass = (cell) => {
    const base = 'inline-flex h-7 w-7 items-center justify-center rounded text-sm';
    const map = {
        approved: 'bg-emerald-100 text-emerald-800',
        submitted: 'bg-sky-100 text-sky-800',
        draft: 'bg-slate-100 text-slate-600',
        returned: 'bg-orange-100 text-orange-800',
        not_submitted: 'bg-rose-100 text-rose-700 font-semibold',
        before_deadline: 'text-slate-300',
    };
    const late = cell.is_late ? ' ring-2 ring-amber-400' : '';
    return `${base} ${map[cell.state] ?? 'text-slate-400'}${late}`;
};

const openReport = (cell) => {
    if (cell.report_id === null) {
        return;
    }
    router.visit(`/reports/${cell.report_id}`);
};
</script>

<template>
    <Head title="提出状況" />

    <AppLayout title="提出状況">
        <!-- 検索条件 -->
        <div class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4">
            <div>
                <label class="mb-1 block text-xs text-slate-500">表示期間</label>
                <select v-model="weekCount" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    <option v-for="option in week_count_options" :key="option.value" :value="option.value">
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
            <button
                type="button"
                class="rounded bg-slate-800 px-4 py-1.5 text-sm text-white hover:bg-slate-700"
                @click="search"
            >
                検索
            </button>
        </div>

        <!-- マトリクス -->
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="sticky left-0 z-10 bg-slate-50 px-4 py-3 text-left font-medium">氏名</th>
                        <th class="px-4 py-3 text-left font-medium">部署</th>
                        <th
                            v-for="period in periods"
                            :key="period.id"
                            class="px-2 py-3 text-center font-medium"
                            :title="`${period.full_label}（期限 ${period.deadline}）`"
                        >
                            {{ period.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows" :key="row.user_id" class="border-b border-slate-100 last:border-0">
                        <td class="sticky left-0 z-10 bg-white px-4 py-2 font-medium text-slate-900">
                            {{ row.user_name }}
                        </td>
                        <td class="px-4 py-2 text-slate-600">{{ row.department_name }}</td>
                        <td v-for="(cell, index) in row.cells" :key="index" class="px-2 py-2 text-center">
                            <button
                                type="button"
                                :class="cellClass(cell)"
                                :title="cell.label + (cell.is_late ? '（遅延）' : '')"
                                :disabled="cell.report_id === null"
                                @click="openReport(cell)"
                            >
                                {{ cell.mark }}
                            </button>
                        </td>
                    </tr>
                    <tr v-if="rows.length === 0">
                        <td :colspan="periods.length + 2" class="px-4 py-8 text-center text-slate-500">
                            該当する利用者がいません。
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 凡例 -->
        <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-xs text-slate-600">
            <span><span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded bg-emerald-100 text-emerald-800">✔</span>承認済み</span>
            <span><span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded bg-sky-100 text-sky-800">▲</span>提出済み</span>
            <span><span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded bg-slate-100 text-slate-600">△</span>下書き</span>
            <span><span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded bg-orange-100 text-orange-800">↩</span>差し戻し</span>
            <span><span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded bg-rose-100 font-semibold text-rose-700">✕</span>未提出</span>
            <span><span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded text-slate-300">―</span>期限前</span>
            <span><span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded ring-2 ring-amber-400">✔</span>遅延して提出</span>
        </div>

        <p class="mt-3 text-xs text-slate-500">
            記号をクリックすると週報の詳細を開きます。状態が「停止」の利用者は表示されません。
        </p>
    </AppLayout>
</template>
