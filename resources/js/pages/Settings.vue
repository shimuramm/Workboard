<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ThemePreview from '@/components/ThemePreview.vue';
import { DEFAULT_THEME, PALETTES, themeLabel } from '@/lib/theme';
import { u } from '@/lib/url';

const current = computed(() =>
    Number(usePage().props.auth.user?.theme ?? DEFAULT_THEME),
);

function dark(bg: string): boolean {
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(bg.slice(i, i + 2), 16));

    return r * 0.299 + g * 0.587 + b * 0.114 < 110;
}

function pick(theme: number) {
    router.put(u('/settings/theme'), { theme }, { preserveScroll: true });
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
    <section class="c-card p-settings__panel">
        <div class="p-settings__head">
            <h2 class="p-settings__h2">カラーテーマ</h2>
            <span class="p-settings__sub"
                >使用中：{{
                    themeLabel(current)
                }}
                ・ 選ぶとすぐに切り替わります</span
            >
        </div>
        <div class="p-settings__grid">
            <button
                v-for="p in PALETTES"
                :key="p.n"
                type="button"
                class="p-settings__theme"
                :class="{ 'is-current': p.n === current }"
                :aria-pressed="p.n === current"
                @click="pick(p.n)"
            >
                <ThemePreview :theme="p.n" />
                <span class="p-settings__theme-foot">
                    <span>{{ themeLabel(p.n) }}</span>
                    <span class="p-settings__theme-tone">{{
                        dark(p.bg) ? '暗め' : '明るめ'
                    }}</span>
                    <span v-if="p.n === current" class="p-settings__theme-state"
                        >使用中</span
                    >
                </span>
            </button>
        </div>
    </section>
</template>
