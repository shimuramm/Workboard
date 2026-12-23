<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, watch } from 'vue';
import Icon from '@/components/Icon.vue';
import { applyTheme, isHex, SWATCHES, type ThemeMode } from '@/lib/theme';
import { u } from '@/lib/url';

const page = usePage();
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
            <div class="c-head__sub">自分の画面だけに反映されます</div>
        </div>
    </div>
    <div class="p-settings">
        <section class="p-settings__section">
            <h2 class="p-settings__title">外観</h2>

            <div
                class="p-settings__group"
                role="radiogroup"
                aria-labelledby="theme-mode"
            >
                <h3 id="theme-mode" class="p-settings__label">表示モード</h3>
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
                        <Icon :name="mode.icon" :size="24" />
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
                            :size="20"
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
                            placeholder="#AAC8F0"
                        />
                    </span>
                </label>
                <span v-if="look.errors.accent" class="p-settings__error">{{
                    look.errors.accent
                }}</span>
                <span v-else-if="!isHex(look.accent)" class="p-settings__error"
                    >6 桁の色のコードを入れてください。</span
                >
            </div>
        </section>

        <div class="c-card p-settings__bar">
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
</template>
