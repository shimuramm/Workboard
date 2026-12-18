<script setup lang="ts">
import { computed } from 'vue';
import { cssVars, derive, palette } from '@/lib/theme';

const { theme } = defineProps<{ theme: number }>();
const vars = computed(() => cssVars(derive(palette(theme))));
</script>

<template>
    <span class="c-preview" :style="vars">
        <span class="c-preview__side">
            <span class="c-preview__mark"></span>
            <span class="c-preview__bar is-on"></span>
            <span class="c-preview__bar"></span>
            <span class="c-preview__bar is-short"></span>
        </span>
        <span class="c-preview__main">
            <span class="c-preview__title"
                >対応状況<small>12月18日 時点</small></span
            >
            <span class="c-preview__card">
                <span class="c-preview__nums"
                    >184<b>78</b><small>期限切れ</small></span
                >
                <span class="c-preview__cells">
                    <span
                        style="
                            background: var(--accent);
                            color: var(--accent-text);
                        "
                        >8</span
                    >
                    <span style="background: var(--h1); color: var(--h1-t)"
                        >2</span
                    >
                    <span style="background: var(--h2); color: var(--h2-t)"
                        >6</span
                    >
                    <span style="background: var(--h3); color: var(--h3-t)"
                        >9</span
                    >
                    <span style="background: var(--h4); color: var(--h4-t)"
                        >17</span
                    >
                </span>
            </span>
            <span class="c-preview__tags">
                <span style="background: var(--text); color: var(--card)"
                    >処理中</span
                >
                <span
                    style="
                        border-radius: 5px;
                        background: var(--alert-bg);
                        color: var(--alert-text);
                    "
                    >期限 12/3</span
                >
                <span
                    style="
                        margin-left: auto;
                        background: var(--accent);
                        color: var(--accent-text);
                    "
                    >ボタン</span
                >
            </span>
        </span>
    </span>
</template>
