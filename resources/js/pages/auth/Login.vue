<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import { u } from '@/lib/url';

defineProps<{ domain: string; googleReady: boolean; devUsers: string[] }>();

const error = computed(() => usePage().props.flash.error);

function devLogin(index: number) {
    router.post(u('/dev-login'), { user: index });
}
</script>

<template>
    <Head title="ログイン" />

    <div class="p-login">
        <div class="p-login__logo">
            <AppLogo :size="34" class="p-login__mark" />
            <span>Workboard</span>
        </div>
        <div class="c-card p-login__card">
            <div>
                <h1 class="p-login__title">ログイン</h1>
                <div class="p-login__lead">
                    会社の Google アカウント（<span class="u-num"
                        >@{{ domain }}</span
                    >）でログインしてください。
                </div>
            </div>
            <div v-if="error" class="wb-alert" role="alert">{{ error }}</div>
            <a
                v-if="googleReady"
                :href="u('/auth/google/redirect')"
                class="p-login__google"
            >
                <span class="p-login__g" aria-hidden="true">G</span>Google
                でログイン
            </a>
            <div v-else class="p-login__lead">
                Google ログインの設定がまだ入っていません。
            </div>
            <div v-if="devUsers.length" class="p-login__dev">
                <span>開発用ログイン（手元の環境だけに表示されます）</span>
                <div class="p-login__dev-list">
                    <button
                        v-for="(name, index) in devUsers"
                        :key="name"
                        type="button"
                        class="c-btn c-btn--small"
                        @click="devLogin(index)"
                    >
                        {{ name }}
                    </button>
                </div>
            </div>
        </div>
        <div class="p-login__note">
            初めてログインすると、利用者として自動で登録されます。<br />パスワードはこのツールに保存されません。
        </div>
    </div>
</template>
