<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Icon from '@/components/Icon.vue';
import { monthDayTime } from '@/lib/format';
import { applyTheme, isHex, SWATCHES, type ThemeMode } from '@/lib/theme';
import { u } from '@/lib/url';

const { backlog } = defineProps<{
    backlog: {
        domain: string | null;
        mode: 'oauth' | 'shared' | 'none';
        connected: boolean;
        fetchedAt: string | null;
    };
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const sections = [
    { id: 'look', title: '外観', icon: 'sun' },
    { id: 'connect', title: '連携設定', icon: 'link' },
];
const current = ref('look');

onMounted(() => {
    const hash = window.location.hash.slice(1);

    if (sections.some((section) => section.id === hash)) {
        current.value = hash;
    }
});

function open(id: string): void {
    current.value = id;
    window.history.replaceState(window.history.state, '', `#${id}`);
    window.scrollTo({ top: 0 });
}

const backlogState = computed(() => {
    if (backlog.mode === 'none') {
        return 'Backlog の接続設定がまだ入っていません。';
    }

    if (!backlog.connected) {
        return 'まだ連携していません。連携すると対応状況に課題が表示されます。';
    }

    return backlog.fetchedAt
        ? `最終読み込み ${monthDayTime(backlog.fetchedAt)}`
        : 'まだ課題を読み込んでいません。';
});

function logout(): void {
    router.post(u('/logout'));
}

function disconnect(): void {
    if (window.confirm('Backlog との連携を解除しますか？')) {
        router.delete(u('/connect/backlog'), {
            preserveState: true,
            preserveScroll: true,
        });
    }
}

const modes: { value: ThemeMode; label: string; icon: string }[] = [
    { value: 'light', label: 'ライト', icon: 'sun' },
    { value: 'dark', label: 'ダーク', icon: 'moon' },
    { value: 'auto', label: '端末に合わせる', icon: 'display' },
];
const look = useForm({
    mode: page.props.theme.mode,
    accent: page.props.theme.accent,
});

watch(
    () => [look.mode, look.accent] as const,
    ([mode, accent]) => isHex(accent) && applyTheme(mode, accent),
);

onBeforeUnmount(() => {
    applyTheme(page.props.theme.mode, page.props.theme.accent);
});

function save(): void {
    look.transform((data) => ({
        ...data,
        accent: data.accent.toUpperCase(),
    })).put(u('/settings/theme'), {
        preserveScroll: true,
        onSuccess: () => look.defaults(),
    });
}

function revert(): void {
    look.reset();
    look.clearErrors();
}
</script>

<template>
    <Head title="設定" />

    <div class="c-head">
        <div class="c-head__main">
            <h1 class="c-head__title">設定</h1>
        </div>
    </div>
    <div class="p-settings">
        <nav class="p-settings__nav" aria-label="設定の項目">
            <a
                v-for="section in sections"
                :key="section.id"
                :href="`#${section.id}`"
                class="p-settings__jump"
                :class="{ 'is-on': current === section.id }"
                :aria-current="current === section.id ? 'true' : undefined"
                @click.prevent="open(section.id)"
            >
                <span class="p-settings__jump-icon"
                    ><Icon :name="section.icon" :size="16"
                /></span>
                <span class="p-settings__jump-title">{{ section.title }}</span>
            </a>
        </nav>

        <div class="p-settings__body">
            <section
                v-show="current === 'look'"
                id="look"
                class="p-settings__section"
            >
                <h2 class="p-settings__title">外観</h2>

                <div
                    class="p-settings__group"
                    role="radiogroup"
                    aria-labelledby="theme-mode"
                >
                    <h3 id="theme-mode" class="p-settings__label">
                        表示モード
                    </h3>
                    <div class="p-settings__modes">
                        <label
                            v-for="mode in modes"
                            :key="mode.value"
                            class="p-settings__mode"
                            :class="{ 'is-on': look.mode === mode.value }"
                        >
                            <input
                                v-model="look.mode"
                                type="radio"
                                name="theme-mode"
                                :value="mode.value"
                                class="p-settings__radio"
                            />
                            <Icon :name="mode.icon" :size="20" />
                            <span class="p-settings__mode-label">{{
                                mode.label
                            }}</span>
                        </label>
                    </div>
                </div>

                <div
                    class="p-settings__group"
                    role="radiogroup"
                    aria-labelledby="theme-accent"
                >
                    <h3 id="theme-accent" class="p-settings__label">
                        テーマカラー
                    </h3>
                    <div class="p-settings__swatches">
                        <label
                            v-for="swatch in SWATCHES"
                            :key="swatch.color"
                            class="p-settings__swatch"
                            :style="{ background: swatch.color }"
                            :title="swatch.name"
                        >
                            <input
                                v-model="look.accent"
                                type="radio"
                                name="theme-accent"
                                :value="swatch.color"
                                class="p-settings__radio"
                                :aria-label="swatch.name"
                            />
                            <Icon
                                name="check"
                                :size="16"
                                class="p-settings__swatch-mark"
                            />
                        </label>
                    </div>
                    <label class="p-settings__custom">
                        カラーコード
                        <span class="p-settings__hex">
                            <span
                                class="p-settings__sample"
                                :style="{
                                    background: isHex(look.accent)
                                        ? look.accent
                                        : 'transparent',
                                }"
                            />
                            <input
                                v-model.trim="look.accent"
                                type="text"
                                maxlength="7"
                                class="p-settings__hex-input"
                                aria-label="色のコード"
                                placeholder="#A6C8F6"
                            />
                        </span>
                    </label>
                    <span v-if="look.errors.accent" class="p-settings__error">{{
                        look.errors.accent
                    }}</span>
                    <span
                        v-else-if="!isHex(look.accent)"
                        class="p-settings__error"
                        >6 桁の色のコードを入れてください。</span
                    >
                </div>
            </section>

            <section
                v-show="current === 'connect'"
                id="connect"
                class="p-settings__section"
            >
                <h2 class="p-settings__title">連携設定</h2>

                <div class="c-card p-settings__service">
                    <div class="p-settings__service-head">
                        <span class="p-settings__logo"
                            ><img
                                :src="u('/img/gmail.png')"
                                width="20"
                                height="20"
                                alt=""
                        /></span>
                        <h3 class="p-settings__service-name">Google</h3>
                        <span class="p-settings__state is-on"
                            ><span class="p-settings__state-mark"></span
                            >ログイン中</span
                        >
                        <button
                            type="button"
                            class="c-btn p-settings__action"
                            @click="logout"
                        >
                            ログアウト
                        </button>
                    </div>
                    <dl class="p-settings__facts">
                        <div class="p-settings__fact">
                            <dt class="p-settings__fact-name">アカウント</dt>
                            <dd class="p-settings__fact-value">
                                {{ user?.name }} ・ {{ user?.email }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="c-card p-settings__service">
                    <div class="p-settings__service-head">
                        <span class="p-settings__logo p-settings__logo--backlog"
                            ><img
                                :src="u('/img/backlog.png')"
                                width="20"
                                height="20"
                                alt=""
                        /></span>
                        <h3 class="p-settings__service-name">Backlog</h3>
                        <span
                            class="p-settings__state"
                            :class="{ 'is-on': backlog.connected }"
                            ><span class="p-settings__state-mark"></span
                            >{{
                                backlog.connected
                                    ? '連携中'
                                    : backlog.mode === 'none'
                                      ? '未設定'
                                      : '未連携'
                            }}</span
                        >
                        <template v-if="backlog.mode === 'oauth'">
                            <button
                                v-if="backlog.connected"
                                type="button"
                                class="c-btn p-settings__action"
                                @click="disconnect"
                            >
                                連携を解除
                            </button>
                            <a
                                v-else
                                :href="u('/connect/backlog/redirect')"
                                class="c-btn c-btn--accent p-settings__action"
                                >連携する</a
                            >
                        </template>
                    </div>
                    <dl class="p-settings__facts">
                        <div v-if="backlog.domain" class="p-settings__fact">
                            <dt class="p-settings__fact-name">スペース</dt>
                            <dd class="p-settings__fact-value">
                                {{ backlog.domain }}
                            </dd>
                        </div>
                        <div class="p-settings__fact">
                            <dt class="p-settings__fact-name">状態</dt>
                            <dd class="p-settings__fact-value">
                                {{ backlogState }}
                            </dd>
                        </div>
                        <div class="p-settings__fact">
                            <dt class="p-settings__fact-name">読み込む内容</dt>
                            <dd class="p-settings__fact-value">
                                担当している課題と、参加している案件の課題
                            </dd>
                        </div>
                        <div
                            v-if="backlog.mode === 'shared'"
                            class="p-settings__fact"
                        >
                            <dt class="p-settings__fact-name">接続の方法</dt>
                            <dd class="p-settings__fact-value">
                                共通の API キー（開発用）
                            </dd>
                        </div>
                    </dl>
                </div>

                <p class="p-settings__hint">
                    連携は自分のアカウントだけに適用されます。解除すると、保存していた連携情報はすぐに削除されます。
                </p>
            </section>

            <div
                v-show="current === 'look' || look.isDirty"
                class="c-card p-settings__bar"
            >
                <span class="p-settings__bar-text">{{
                    look.isDirty ? '保存していない変更があります' : ''
                }}</span>
                <button
                    type="button"
                    class="c-btn p-settings__bar-revert"
                    :disabled="!look.isDirty || look.processing"
                    @click="revert"
                >
                    元に戻す
                </button>
                <button
                    type="button"
                    class="c-btn c-btn--accent p-settings__bar-save"
                    :disabled="
                        !look.isDirty || look.processing || !isHex(look.accent)
                    "
                    @click="save"
                >
                    {{ look.processing ? '保存中…' : '変更を保存' }}
                </button>
            </div>
        </div>
    </div>
</template>
