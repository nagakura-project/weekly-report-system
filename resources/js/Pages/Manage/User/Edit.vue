<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../../../Layouts/AppLayout.vue';

const props = defineProps({
    user: { type: Object, default: null },
    department_options: { type: Array, default: () => [] },
    role_options: { type: Array, default: () => [] },
    status_options: { type: Array, default: () => [] },
    approver_options: { type: Array, default: () => [] },
    assigned_as_approver_count: { type: Number, default: 0 },
});

const isNew = computed(() => props.user === null);

const form = useForm({
    employee_number: props.user?.employee_number ?? '',
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    password: '',
    role: props.user?.role ?? 'member',
    status: props.user?.status ?? 'active',
    department_id: props.user?.department_id ?? '',
    approver_id: props.user?.approver_id ?? '',
    deputy_approver_id: props.user?.deputy_approver_id ?? '',
});

const passwordForm = useForm({
    password: '',
});

const submit = () => {
    if (isNew.value) {
        form.post('/manage/users');
        return;
    }
    form.put(`/manage/users/${props.user.id}`);
};

const reissuePassword = () => {
    if (window.confirm('パスワードを再発行します。よろしいですか？') !== true) {
        return;
    }
    passwordForm.put(`/manage/users/${props.user.id}/password`, {
        onSuccess: () => passwordForm.reset(),
    });
};
</script>

<template>
    <Head :title="isNew ? '利用者の登録' : '利用者の編集'" />

    <AppLayout :title="isNew ? '利用者の登録' : '利用者の編集'">
        <div class="max-w-2xl space-y-6">
            <p
                v-if="!isNew && assigned_as_approver_count > 0"
                class="rounded border border-sky-300 bg-sky-50 px-4 py-3 text-sm text-sky-900"
            >
                この利用者は {{ assigned_as_approver_count }} 名の承認者に設定されています。
                権限を「メンバー」に変えたり状態を「停止」にすると、その週報を承認できなくなります。
            </p>

            <form class="space-y-5 rounded-lg border border-slate-200 bg-white p-6" @submit.prevent="submit">
                <div>
                    <label for="employee_number" class="mb-1 block text-sm font-medium text-slate-700">
                        社員番号 <span class="text-rose-600">※必須</span>
                    </label>
                    <input
                        id="employee_number"
                        v-model="form.employee_number"
                        type="text"
                        maxlength="20"
                        class="w-56 rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p v-if="form.errors.employee_number" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.employee_number }}
                    </p>
                </div>

                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-slate-700">
                        氏名 <span class="text-rose-600">※必須</span>
                    </label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        maxlength="100"
                        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-sm text-rose-600">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">
                        メールアドレス <span class="text-rose-600">※必須</span>
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        maxlength="255"
                        class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p class="mt-1 text-xs text-slate-500">ログインIDとリマインドの宛先になります。</p>
                    <p v-if="form.errors.email" class="mt-1 text-sm text-rose-600">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="department_id" class="mb-1 block text-sm font-medium text-slate-700">
                        所属部署 <span class="text-rose-600">※必須</span>
                    </label>
                    <select
                        id="department_id"
                        v-model="form.department_id"
                        class="rounded border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">選択してください</option>
                        <option v-for="option in department_options" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <p v-if="form.errors.department_id" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.department_id }}
                    </p>
                </div>

                <div>
                    <span class="mb-1 block text-sm font-medium text-slate-700">
                        権限 <span class="text-rose-600">※必須</span>
                    </span>
                    <div class="flex gap-5">
                        <label v-for="option in role_options" :key="option.value" class="flex items-center gap-2 text-sm">
                            <input v-model="form.role" type="radio" :value="option.value" />
                            {{ option.label }}
                        </label>
                    </div>
                    <p v-if="form.errors.role" class="mt-1 text-sm text-rose-600">{{ form.errors.role }}</p>
                </div>

                <div>
                    <label for="approver_id" class="mb-1 block text-sm font-medium text-slate-700">
                        主承認者 <span class="text-rose-600">※必須</span>
                    </label>
                    <select
                        id="approver_id"
                        v-model="form.approver_id"
                        class="rounded border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">選択してください</option>
                        <option v-for="option in approver_options" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <p class="mt-1 text-xs text-slate-500">有効な管理者のみ選べます。</p>
                    <p v-if="form.errors.approver_id" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.approver_id }}
                    </p>
                </div>

                <div>
                    <label for="deputy_approver_id" class="mb-1 block text-sm font-medium text-slate-700">
                        代理承認者
                    </label>
                    <select
                        id="deputy_approver_id"
                        v-model="form.deputy_approver_id"
                        class="rounded border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">設定しない</option>
                        <option v-for="option in approver_options" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <p v-if="form.errors.deputy_approver_id" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.deputy_approver_id }}
                    </p>
                </div>

                <div>
                    <span class="mb-1 block text-sm font-medium text-slate-700">
                        状態 <span class="text-rose-600">※必須</span>
                    </span>
                    <div class="flex gap-5">
                        <label v-for="option in status_options" :key="option.value" class="flex items-center gap-2 text-sm">
                            <input v-model="form.status" type="radio" :value="option.value" />
                            {{ option.label }}
                        </label>
                    </div>
                    <p v-if="form.errors.status" class="mt-1 text-sm text-rose-600">{{ form.errors.status }}</p>
                </div>

                <!-- 登録時のみ初期パスワードを入力する -->
                <div v-if="isNew" class="border-t border-slate-200 pt-5">
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
                        初期パスワード <span class="text-rose-600">※必須</span>
                    </label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="text"
                        class="w-64 rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    />
                    <p class="mt-1 text-xs text-slate-500">
                        8文字以上。本人に伝えたあと、本人がパスワード変更画面で変更します。
                    </p>
                    <p v-if="form.errors.password" class="mt-1 text-sm text-rose-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div class="flex gap-3 border-t border-slate-200 pt-5">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50"
                    >
                        {{ isNew ? '登録する' : '更新する' }}
                    </button>
                    <a
                        href="/manage/users"
                        class="ml-auto rounded border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"
                    >
                        戻る
                    </a>
                </div>
            </form>

            <!-- 編集時のパスワード再発行 -->
            <section v-if="!isNew" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="text-sm font-semibold text-slate-700">パスワードの再発行</h2>
                <p class="text-xs text-slate-500">
                    本人がパスワードを忘れた場合に、管理者が新しいパスワードを発行します。
                </p>
                <div>
                    <input
                        v-model="passwordForm.password"
                        type="text"
                        class="w-64 rounded border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                        placeholder="8文字以上"
                    />
                    <p v-if="passwordForm.errors.password" class="mt-1 text-sm text-rose-600">
                        {{ passwordForm.errors.password }}
                    </p>
                </div>
                <button
                    type="button"
                    :disabled="passwordForm.processing"
                    class="rounded border border-slate-400 px-4 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50 disabled:opacity-50"
                    @click="reissuePassword"
                >
                    パスワードを再発行する
                </button>
            </section>
        </div>
    </AppLayout>
</template>
