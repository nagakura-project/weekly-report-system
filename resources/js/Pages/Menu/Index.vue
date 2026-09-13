<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({
    dashboard: { type: Object, required: true },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth.is_admin);

const statusLabel = computed(() => props.dashboard.current_report?.status_label ?? '未提出');

const reportLink = computed(() => {
    const report = props.dashboard.current_report;
    if (report === null) {
        return '/reports/create';
    }
    return report.is_editable ? `/reports/${report.id}/edit` : `/reports/${report.id}`;
});

const reportLinkLabel = computed(() => {
    const report = props.dashboard.current_report;
    if (report === null) {
        return '週報を書く';
    }
    return report.is_editable ? '週報を書く' : '週報を見る';
});
</script>

<template>
    <Head title="メニュー" />

    <AppLayout title="メニュー">
        <!-- 今週の週報 -->
        <section class="mb-6 rounded-lg border border-slate-200 bg-white p-6">
            <div v-if="dashboard.current_period" class="flex items-start justify-between gap-6">
                <div>
                    <p class="text-sm text-slate-500">今週の週報</p>
                    <p class="mt-1 text-lg font-medium text-slate-900">
                        {{ dashboard.current_period.label }}
                    </p>
                    <div class="mt-3 flex items-center gap-6 text-sm">
                        <span>
                            状態:
                            <span class="font-medium text-slate-900">{{ statusLabel }}</span>
                        </span>
                        <span class="text-slate-600">
                            提出期限: {{ dashboard.current_period.deadline }}
                        </span>
                    </div>
                </div>
                <a
                    :href="reportLink"
                    class="shrink-0 rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700"
                >
                    {{ reportLinkLabel }}
                </a>
            </div>
            <p v-else class="text-sm text-slate-500">
                今週の週次期間がまだ生成されていません。
            </p>
        </section>

        <!-- 警告 -->
        <div v-if="dashboard.is_overdue" class="mb-3 rounded border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            提出期限を過ぎています。週報が未提出です。
        </div>
        <div v-if="dashboard.returned_count > 0" class="mb-3 flex items-center justify-between rounded border border-orange-300 bg-orange-50 px-4 py-3 text-sm text-orange-900">
            <span>差し戻された週報が {{ dashboard.returned_count }} 件あります。</span>
            <a href="/reports" class="font-medium underline">確認する</a>
        </div>
        <div v-if="isAdmin && dashboard.waiting_approval_count > 0" class="mb-3 flex items-center justify-between rounded border border-sky-300 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <span>承認待ちの週報が {{ dashboard.waiting_approval_count }} 件あります。</span>
            <a href="/manage/approvals" class="font-medium underline">確認する</a>
        </div>

        <!-- 週報 -->
        <section class="mt-8">
            <h2 class="mb-3 border-b border-slate-200 pb-2 text-sm font-semibold text-slate-500">週報</h2>
            <div class="flex flex-wrap gap-3">
                <a href="/reports" class="rounded border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 hover:bg-slate-50">週報一覧</a>
                <a href="/exports" class="rounded border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 hover:bg-slate-50">CSV出力</a>
            </div>
        </section>

        <!-- 管理 -->
        <section v-if="isAdmin" class="mt-8">
            <h2 class="mb-3 border-b border-slate-200 pb-2 text-sm font-semibold text-slate-500">管理</h2>
            <div class="flex flex-wrap gap-3">
                <a href="/manage/approvals" class="rounded border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 hover:bg-slate-50">承認待ち一覧</a>
                <a href="/manage/users" class="rounded border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 hover:bg-slate-50">利用者管理</a>
                <a href="/manage/submission-status" class="rounded border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 hover:bg-slate-50">提出状況</a>
                <a href="/manage/reminder-settings" class="rounded border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 hover:bg-slate-50">リマインド設定</a>
            </div>
        </section>
    </AppLayout>
</template>
