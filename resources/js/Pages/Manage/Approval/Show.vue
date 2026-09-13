<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    report: { type: Object, required: true },
    histories: { type: Array, default: () => [] },
    can_approve: { type: Boolean, default: false },
    can_cancel_approval: { type: Boolean, default: false },
});

const form = useForm({
    reason: '',
});

const reasonLabel = computed(() => (props.can_cancel_approval ? '取り消しの理由' : '差し戻しの理由'));

const approve = () => {
    if (window.confirm('この週報を承認します。よろしいですか？') !== true) {
        return;
    }
    form.post(`/manage/approvals/${props.report.id}/approve`);
};

const returnReport = () => {
    if (window.confirm('この週報を差し戻します。よろしいですか？') !== true) {
        return;
    }
    form.post(`/manage/approvals/${props.report.id}/return`);
};

const cancelApproval = () => {
    if (window.confirm('承認を取り消します。週報は提出済みの状態に戻ります。よろしいですか？') !== true) {
        return;
    }
    form.post(`/manage/approvals/${props.report.id}/cancel`);
};
</script>

<template>
    <Head title="週報の確認" />

    <AppLayout title="週報の確認">
        <div class="max-w-3xl space-y-6">
            <!-- 概要 -->
            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <p class="text-sm text-slate-500">対象週</p>
                <p class="text-lg font-medium text-slate-900">{{ report.period_label }}</p>

                <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    <div class="flex gap-2">
                        <dt class="text-slate-500">提出者</dt>
                        <dd class="text-slate-900">
                            {{ report.user_name }}
                            <span class="text-slate-500">
                                （{{ report.department_name }} / {{ report.employee_number }}）
                            </span>
                        </dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="text-slate-500">状態</dt>
                        <dd class="text-slate-900">
                            {{ report.status_label }}
                            <span v-if="report.is_late" class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">
                                遅延
                            </span>
                        </dd>
                    </div>
                    <div v-if="report.submitted_at" class="flex gap-2">
                        <dt class="text-slate-500">提出日時</dt>
                        <dd class="text-slate-900">{{ report.submitted_at }}</dd>
                    </div>
                    <div v-if="report.approver_name" class="flex gap-2">
                        <dt class="text-slate-500">承認者</dt>
                        <dd class="text-slate-900">{{ report.approver_name }}</dd>
                    </div>
                    <div v-if="report.approved_at" class="flex gap-2">
                        <dt class="text-slate-500">承認日時</dt>
                        <dd class="text-slate-900">{{ report.approved_at }}</dd>
                    </div>
                </dl>
            </section>

            <!-- 本文 -->
            <section class="space-y-5 rounded-lg border border-slate-200 bg-white p-6">
                <div>
                    <h2 class="mb-2 border-b border-slate-200 pb-1 text-sm font-semibold text-slate-500">今週の実績</h2>
                    <p class="whitespace-pre-wrap text-sm text-slate-900">{{ report.achievement }}</p>
                </div>
                <div>
                    <h2 class="mb-2 border-b border-slate-200 pb-1 text-sm font-semibold text-slate-500">来週の予定</h2>
                    <p class="whitespace-pre-wrap text-sm text-slate-900">{{ report.plan }}</p>
                </div>
                <div>
                    <h2 class="mb-2 border-b border-slate-200 pb-1 text-sm font-semibold text-slate-500">課題・相談事項</h2>
                    <p v-if="report.issue" class="whitespace-pre-wrap text-sm text-slate-900">{{ report.issue }}</p>
                    <p v-else class="text-sm text-slate-400">（記載なし）</p>
                </div>
            </section>

            <!-- 履歴 -->
            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="mb-3 border-b border-slate-200 pb-1 text-sm font-semibold text-slate-500">履歴</h2>
                <ol v-if="histories.length > 0" class="space-y-3 text-sm">
                    <li v-for="history in histories" :key="history.id" class="flex flex-wrap gap-4">
                        <span class="shrink-0 text-slate-500">{{ history.operated_at }}</span>
                        <span class="shrink-0 text-slate-900">{{ history.operator_name }}</span>
                        <span class="shrink-0 font-medium text-slate-900">{{ history.action_label }}</span>
                        <span v-if="history.reason" class="w-full whitespace-pre-wrap pl-4 text-slate-600">
                            理由: {{ history.reason }}
                        </span>
                    </li>
                </ol>
                <p v-else class="text-sm text-slate-400">履歴はありません。</p>
            </section>

            <!-- 操作 -->
            <section
                v-if="can_approve || can_cancel_approval"
                class="space-y-4 rounded-lg border border-slate-200 bg-white p-6"
            >
                <div>
                    <div class="mb-1 flex items-baseline justify-between">
                        <label for="reason" class="text-sm font-medium text-slate-700">
                            {{ reasonLabel }} <span class="text-rose-600">※必須</span>
                        </label>
                        <span class="text-xs text-slate-500">{{ form.reason.length }} / 500</span>
                    </div>
                    <textarea
                        id="reason"
                        v-model="form.reason"
                        rows="3"
                        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p v-if="form.errors.reason" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.reason }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        承認する場合、理由の入力は不要です。
                    </p>
                </div>

                <div class="flex gap-3 border-t border-slate-200 pt-4">
                    <button
                        v-if="can_approve"
                        type="button"
                        :disabled="form.processing"
                        class="rounded bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-600 disabled:opacity-50"
                        @click="approve"
                    >
                        承認する
                    </button>
                    <button
                        v-if="can_approve"
                        type="button"
                        :disabled="form.processing"
                        class="rounded border border-orange-400 px-4 py-2 text-sm font-medium text-orange-800 hover:bg-orange-50 disabled:opacity-50"
                        @click="returnReport"
                    >
                        差し戻す
                    </button>
                    <button
                        v-if="can_cancel_approval"
                        type="button"
                        :disabled="form.processing"
                        class="rounded border border-slate-400 px-4 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50 disabled:opacity-50"
                        @click="cancelApproval"
                    >
                        承認を取り消す
                    </button>
                    <a
                        href="/manage/approvals"
                        class="ml-auto rounded border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                    >
                        戻る
                    </a>
                </div>
            </section>

            <!-- 操作できない場合 -->
            <div v-else class="flex">
                <a
                    href="/manage/approvals"
                    class="rounded border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                >
                    戻る
                </a>
            </div>
        </div>
    </AppLayout>
</template>
