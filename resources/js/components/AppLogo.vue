<script setup lang="ts">
withDefaults(defineProps<{ size?: number }>(), { size: 34 });

const tones = ['#f6f8fb', '#cfd4dc', '#8e97a3', '#4a505a'];
const art = [
    '.....02.....',
    '.....02.....',
    '.....02.....',
    '....0022....',
    '....0022....',
    '...100221...',
    '...110211...',
    '..11102111..',
    '111111111111',
    '333333222222',
    '..33323222..',
    '...322332...',
    '....2233....',
    '....2233....',
    '.....23.....',
    '.....23.....',
    '.....23.....',
];
const cols = art[0].length;
const rows = art.length;

const paths = tones
    .map((fill, k) => ({
        fill,
        d: art
            .flatMap((line, j) =>
                [...line].map((c, i) =>
                    c === String(k) ? `M${i} ${j}h1v1h-1z` : '',
                ),
            )
            .join(''),
    }))
    .filter((p) => p.d);
</script>

<template>
    <svg
        :width="Math.round((size * cols) / rows)"
        :height="size"
        :viewBox="`0 0 ${cols} ${rows}`"
        shape-rendering="crispEdges"
        class="c-logo"
        aria-hidden="true"
    >
        <path v-for="p in paths" :key="p.fill" :d="p.d" :fill="p.fill" />
    </svg>
</template>
