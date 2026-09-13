<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    rows: { type: Object, required: true },
    conditions: { type: Object, required: true },
    department_options: { type: Array, default: () => [] },
    role_options: { type: Array, default: () => [] },
    status_options: { type: Array, default: () => [] },
});

const departmentId = ref(props.conditions.department_id ?? '');
const role = ref(props.conditions.role ?? '');
const status = ref(props.conditions.status ?? 'active');

const search = () => {
    router.get('/manage/users', {
        department_id: departmentId.value,
        role: role.value,
        status: status.value,
    }, { preserveState: true, replace: true });
};

const clear = () => {
    departmentId.value = '';
    role.value = '';
    status.value = 'all';
    search();
};
</script>

<template>
    <Head title="利用者管理" />

    <AppLayout title="利用者管理">
        <!-- 検索条件 -->
        <div class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4">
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
                <label class="mb-1 block text-xs text-slate-500">権限</label>
                <select v-model="role" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">すべて</option>
                    <option v-for="option in role_options" :key="option.value" :value="option.value">
                        {{ option.label }}
                    </option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">状態</label>
                <select v-model="status" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="all">すべて</option>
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
                href="/manage/users/create"
                class="ml-auto rounded bg-slate-800 px-4 py-1.5 text-sm font-medium text-white hover:bg-slate-700"
            >
                新規登録
            </a>
        </div>

        <!-- 一覧 -->
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-left text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">社員番号</th>
                        <th class="px-4 py-3 font-medium">氏名</th>
                        <th class="px-4 py-3 font-medium">部署</th>
                        <th class="px-4 py-3 font-medium">権限</th>
                        <th class="px-4 py-3 font-medium">承認者（主 / 代理）</th>
                        <th class="px-4 py-3 font-medium">状態</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in rows.data"
                        :key="row.id"
                        class="border-b border-slate-100 last:border-0"
                        :class="row.status === 'suspended' ? 'text-slate-400' : ''"
                    >
                        <td class="px-4 py-3 font-mono text-xs">{{ row.employee_number }}</td>
                        <td class="px-4 py-3 font-medium" :class="row.status === 'suspended' ? '' : 'text-slate-900'">
                            {{ row.name }}
                        </td>
                        <td class="px-4 py-3">{{ row.department_name }}</td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded px-2 py-0.5 text-xs"
                                :class="row.role_label === '管理者' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-700'"
                            >
                                {{ row.role_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            {{ row.approver_name ?? '―' }}
                            <span class="text-slate-400"> / {{ row.deputy_approver_name ?? '―' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded px-2 py-0.5 text-xs"
                                :class="row.status === 'suspended' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'"
                            >
                                {{ row.status_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a
                                :href="`/manage/users/${row.id}/edit`"
                                class="rounded border border-slate-300 px-3 py-1 text-xs text-slate-700 hover:bg-slate-50"
                            >
                                編集
                            </a>
                        </td>
                    </tr>
                    <tr v-if="rows.data.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                            該当する利用者がいません。
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="mt-3 text-xs text-slate-500">
            利用者は削除できません。退職・休止の場合は状態を「停止」にしてください。
        </p>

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
