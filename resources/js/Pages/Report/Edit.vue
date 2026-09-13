<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({
    report: { type: Object, default: null },
    selectable_periods: { type: Array, default: () => [] },
    selected_period_id: { type: Number, default: null },
    return_reason: { type: String, default: null },
    is_deadline_passed: { type: Boolean, default: false },
});

const isNew = computed(() => props.report === null);

const form = useForm({
    action: 'draft',
    weekly_period_id: props.selected_period_id,
    achievement: props.report?.achievement ?? '',
    plan: props.report?.plan ?? '',
    issue: props.report?.issue ?? '',
});

const save = (action) => {
    form.action = action;

    if (action === 'submit' && window.confirm('週報を提出します。提出後は編集できません。よろしいですか？') !== true) {
        return;
    }

    if (isNew.value) {
        form.post('/reports');
        return;
    }

    form.put(`/reports/${props.report.id}`);
};

const periodLabel = computed(() => {
    if (props.report !== null) {
        return props.report.period_label;
    }
    const found = props.selectable_periods.find((period) => period.id === form.weekly_period_id);
    return found?.label ?? '';
});
</script>

<template>
    <Head :title="isNew ? '週報の作成' : '週報の編集'" />

    <AppLayout :title="isNew ? '週報の作成' : '週報の編集'">
        <div class="max-w-3xl">
            <!-- 差し戻し理由 -->
            <div v-if="return_reason" class="mb-6 rounded border border-orange-300 bg-orange-50 px-4 py-3 text-sm text-orange-900">
                <p class="font-medium">この週報は差し戻されています</p>
                <p class="mt-1 whitespace-pre-wrap">理由: {{ return_reason }}</p>
            </div>

            <form class="space-y-6 rounded-lg border border-slate-200 bg-white p-6" @submit.prevent>
                <!-- 対象週 -->
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">
                        対象週 <span class="text-rose-600">※必須</span>
                    </label>
                    <select
                        v-if="isNew"
                        v-model="form.weekly_period_id"
                        class="rounded border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option v-for="period in selectable_periods" :key="period.id" :value="period.id">
                            {{ period.label }}
                        </option>
                    </select>
                    <p v-else class="text-sm text-slate-900">{{ periodLabel }}</p>
                    <p v-if="form.errors.weekly_period_id" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.weekly_period_id }}
                    </p>
                    <p v-if="isNew && selectable_periods.length === 0" class="mt-1 text-sm text-slate-500">
                        作成できる対象週がありません。
                    </p>
                </div>

                <!-- 今週の実績 -->
                <div>
                    <div class="mb-1 flex items-baseline justify-between">
                        <label for="achievement" class="text-sm font-medium text-slate-700">
                            今週の実績 <span class="text-rose-600">※必須</span>
                        </label>
                        <span class="text-xs text-slate-500">{{ form.achievement.length }} / 2000</span>
                    </div>
                    <textarea
                        id="achievement"
                        v-model="form.achievement"
                        rows="6"
                        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p v-if="form.errors.achievement" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.achievement }}
                    </p>
                </div>

                <!-- 来週の予定 -->
                <div>
                    <div class="mb-1 flex items-baseline justify-between">
                        <label for="plan" class="text-sm font-medium text-slate-700">
                            来週の予定 <span class="text-rose-600">※必須</span>
                        </label>
                        <span class="text-xs text-slate-500">{{ form.plan.length }} / 2000</span>
                    </div>
                    <textarea
                        id="plan"
                        v-model="form.plan"
                        rows="6"
                        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p v-if="form.errors.plan" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.plan }}
                    </p>
                </div>

                <!-- 課題・相談事項 -->
                <div>
                    <div class="mb-1 flex items-baseline justify-between">
                        <label for="issue" class="text-sm font-medium text-slate-700">課題・相談事項</label>
                        <span class="text-xs text-slate-500">{{ form.issue.length }} / 1000</span>
                    </div>
                    <textarea
                        id="issue"
                        v-model="form.issue"
                        rows="4"
                        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p v-if="form.errors.issue" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.issue }}
                    </p>
                </div>

                <!-- 遅延の注意 -->
                <p v-if="is_deadline_passed" class="rounded bg-amber-50 px-3 py-2 text-sm text-amber-900">
                    提出期限を過ぎています。今提出すると遅延として記録されます。
                </p>

                <!-- 操作 -->
                <div class="flex gap-3 border-t border-slate-200 pt-5">
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="rounded border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                        @click="save('draft')"
                    >
                        下書き保存
                    </button>
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50"
                        @click="save('submit')"
                    >
                        提出する
                    </button>
                    <a
                        href="/reports"
                        class="ml-auto rounded border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                    >
                        キャンセル
                    </a>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
