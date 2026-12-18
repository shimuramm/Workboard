<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { monthDayTime } from '@/lib/format';
import { u } from '@/lib/url';

const { backlog } = defineProps<{
    backlog: {
        domain: string | null;
        mode: 'oauth' | 'shared' | 'none';
        connected: boolean;
        fetchedAt: string | null;
    };
}>();

const user = computed(() => usePage().props.auth.user);

const backlogDetail = computed(() => {
    if (backlog.mode === 'none') {
        return 'Backlog の接続設定がまだ入っていません。';
    }

    if (!backlog.connected) {
        return 'まだ連携していません。連携するとボードに課題が表示されます';
    }

    const fetched = backlog.fetchedAt
        ? ` ・ 最終読み込み ${monthDayTime(backlog.fetchedAt)}`
        : '';
    const shared =
        backlog.mode === 'shared'
            ? ' ・ 共通の API キーで接続中（開発用）'
            : '';

    return `${backlog.domain}${fetched}${shared}`;
});

function logout() {
    router.post(u('/logout'));
}

function disconnect() {
    if (window.confirm('Backlog との連携を解除しますか？')) {
        router.delete(u('/connect/backlog'));
    }
}
</script>

<template>
    <Head title="連携設定" />

    <div class="c-head">
        <div class="c-head__main">
            <h1 class="c-head__title">連携設定</h1>
            <div class="c-head__sub">
                連携は自分のアカウントだけに適用されます。いつでも解除できます。
            </div>
        </div>
    </div>
    <section class="c-card p-connect__account">
        <span class="c-avatar is-me p-connect__avatar" aria-hidden="true">{{
            user?.name.slice(0, 1)
        }}</span>
        <div class="p-connect__account-main">
            <div class="p-connect__label">ログイン中の Google アカウント</div>
            <div class="p-connect__value">
                {{ user?.name }} ・ <span class="u-num">{{ user?.email }}</span>
            </div>
        </div>
        <button type="button" class="c-btn" @click="logout">ログアウト</button>
    </section>
    <section class="c-card p-connect__service">
        <span class="p-connect__mark" aria-hidden="true">B</span>
        <div class="p-connect__body">
            <div class="p-connect__name-row">
                <h2 class="p-connect__name">Backlog</h2>
                <span
                    class="p-connect__badge"
                    :class="{ 'is-on': backlog.connected }"
                    >{{ backlog.connected ? '連携済み' : '未連携' }}</span
                >
            </div>
            <div class="p-connect__desc">
                各自の Backlog の権限の範囲で、課題を読み込みます。
            </div>
            <ul class="p-connect__list">
                <li>
                    担当している課題と、参加している案件の課題を読み込みます
                </li>
            </ul>
            <div class="p-connect__detail">{{ backlogDetail }}</div>
        </div>
        <template v-if="backlog.mode === 'oauth'">
            <button
                v-if="backlog.connected"
                type="button"
                class="c-btn"
                @click="disconnect"
            >
                連携を解除
            </button>
            <a
                v-else
                :href="u('/connect/backlog/redirect')"
                class="c-btn c-btn--primary"
                >連携する</a
            >
        </template>
    </section>
    <section class="c-card p-connect__service">
        <span class="p-connect__mark" aria-hidden="true">M</span>
        <div class="p-connect__body">
            <div class="p-connect__name-row">
                <h2 class="p-connect__name">Gmail</h2>
                <span class="p-connect__badge">準備中</span>
            </div>
            <div class="p-connect__desc">
                メールから Backlog の課題を作るときに使います。
            </div>
            <div class="p-connect__detail">この機能はまだ使えません。</div>
        </div>
    </section>
    <div class="p-connect__note">
        連携を解除すると、保存していた連携情報はすぐに削除されます。
    </div>
</template>
