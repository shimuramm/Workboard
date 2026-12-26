<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

const { tag = 'div', on = '.is-on' } = defineProps<{
    tag?: string;
    on?: string;
}>();

const box = ref<HTMLElement | null>(null);
const bar = ref({
    x: 0,
    y: 0,
    width: 0,
    height: 0,
    shown: false,
    ready: false,
});
let watcher: MutationObserver | null = null;
let resizer: ResizeObserver | null = null;

function place() {
    const active = box.value?.querySelector<HTMLElement>(on);
    const now = bar.value;

    if (!active) {
        if (now.shown) {
            bar.value = { ...now, shown: false, ready: false };
        }

        return;
    }

    const next = {
        x: active.offsetLeft,
        y: active.offsetTop,
        width: active.offsetWidth,
        height: active.offsetHeight,
        shown: true,
        ready: now.shown,
    };

    if (
        next.x !== now.x ||
        next.y !== now.y ||
        next.width !== now.width ||
        next.height !== now.height ||
        next.shown !== now.shown ||
        next.ready !== now.ready
    ) {
        bar.value = next;
    }
}

onMounted(() => {
    if (!box.value) {
        return;
    }

    place();
    watcher = new MutationObserver(place);
    watcher.observe(box.value, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['class'],
    });
    resizer = new ResizeObserver(place);
    resizer.observe(box.value);
    void document.fonts?.ready.then(place);
});

onBeforeUnmount(() => {
    watcher?.disconnect();
    resizer?.disconnect();
});
</script>

<template>
    <component :is="tag" ref="box" class="c-slide">
        <span
            class="c-slide__bar"
            :class="{ 'is-ready': bar.ready, 'is-shown': bar.shown }"
            :style="{
                width: `${bar.width}px`,
                height: `${bar.height}px`,
                transform: `translate(${bar.x}px, ${bar.y}px)`,
            }"
            aria-hidden="true"
        ></span>
        <slot />
    </component>
</template>
