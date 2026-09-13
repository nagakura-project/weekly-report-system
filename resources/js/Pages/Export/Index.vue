<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({
    conditions: { type: Object, required: true },
    status_options: { type: Array, default: () => [] },
    is_admin: { type: Boolean, default: false },
    department_options: { type: Array, default: () => [] },
    user_options: { type: Array, default: () => [] },
    target_count: { type: Number, default: 0 },
});

const from = ref(props.conditions.from);
const to = ref(props.conditions.to);
const statuses = ref([...props.conditions.statuses]);
const departmentId = ref(props.conditions.department_id ?? '');
const userId = ref(props.conditions.user_id ?? '');
const errors = ref({});

// 条件を変えたら件数を取り直す
const refreshCount = () => {
    router.get('/exports', {
        from: from.value,
        to: to.value,
        statuses: statuses.value,
        department_id: departmentId.value,
        user_id: userId.value,
    }, { preserveState: true, replace: true, preserveScroll: true });
};

watch([from, to, statuses, departmentId, userId], refreshCount, { deep: true });

// CSVはファイルとして返るため Inertia ではなく通常のフォーム送信で取得する
const exportCsv = (event) => {
    errors.value = {};

    if (statuses.value.length === 0) {
        errors.value.statuses = '状態を1つ以上選択してください。';
        event.preventDefault();
        return;
    }

    if (from.value > to.value) {
        errors.value.from = '対象期間の開始日は終了日より前の日付を指定してください。';
        event.preventDefault();
    }
};
</script>

<template>
    <Head title="CSV出力" />

    <AppLayout title="CSV出力">
        <form
            method="post"
            action="/exports"
            class="max-w-2xl space-y-5 rounded-lg border border-slate-200 bg-white p-6"
            @submit="exportCsv"
        >
            <input type="hidden" name="_token" :value="$page.props.csrf_token" />

            <div>
                <span class="mb-1 block text-sm font-medium text-slate-700">
                    対象期間 <span class="text-rose-600">※必須</span>
                </span>
                <div class="flex items-center gap-2">
                    <input
                        v-model="from"
                        type="date"
                        name="from"
                        class="rounded border border-slate-300 px-3 py-2 text-sm"
                    />
                    <span class="text-slate-500">〜</span>
                    <input
                        v-model="to"
                        type="date"
                        name="to"
                        class="rounded border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>
                <p class="mt-1 text-xs text-slate-500">対象週の開始日で絞り込みます。期間は1年以内。</p>
                <p v-if="errors.from" class="mt-1 text-sm text-rose-600">{{ errors.from }}</p>
            </div>

            <div>
                <span class="mb-1 block text-sm font-medium text-slate-700">状態</span>
                <div class="flex flex-wrap gap-4">
                    <label v-for="option in status_options" :key="option.value" class="flex items-center gap-2 text-sm">
                        <input
                            v-model="statuses"
                            type="checkbox"
                            name="statuses[]"
                            :value="option.value"
                            class="rounded border-slate-300"
                        />
                        {{ option.label }}
                    </label>
                </div>
                <p v-if="errors.statuses" class="mt-1 text-sm text-rose-600">{{ errors.statuses }}</p>
            </div>

            <template v-if="is_admin">
                <div class="border-t border-slate-200 pt-5">
                    <label class="mb-1 block text-sm font-medium text-slate-700">部署</label>
                    <select
                        v-model="departmentId"
                        name="department_id"
                        class="rounded border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">すべて</option>
                        <option v-for="option in department_options" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">提出者</label>
                    <select
                        v-model="userId"
                        name="user_id"
                        class="rounded border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">すべて</option>
                        <option v-for="option in user_options" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </div>
            </template>

            <p v-else class="text-xs text-slate-500">
                出力できるのは自分の週報のみです。
            </p>

            <div class="border-t border-slate-200 pt-5">
                <p class="text-sm">
                    対象件数:
                    <span class="font-mono text-lg font-semibold text-slate-900">{{ target_count }}</span>
                    件
                </p>
            </div>

            <div class="flex gap-3">
                <button
                    type="submit"
                    :disabled="target_count === 0"
                    class="rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50"
                >
                    CSVを出力する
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
