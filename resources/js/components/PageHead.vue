<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

defineProps<{ title: string }>();

const now = ref(new Date());
let timer = 0;

const date = computed(() => {
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${now.value.getFullYear()}/${pad(now.value.getMonth() + 1)}/${pad(now.value.getDate())}`;
});

const day = computed(
    () => ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'][now.value.getDay()],
);

onMounted(() => {
    timer = window.setInterval(() => (now.value = new Date()), 60000);
});

onBeforeUnmount(() => window.clearInterval(timer));
</script>

<template>
    <Head :title="title" />
    <header class="c-head">
        <div class="c-head__bar">
            <p class="c-head__date">
                <time :datetime="date.replaceAll('/', '-')">{{ date }}</time>
                <span class="c-head__day">{{ day }}</span>
            </p>
            <slot />
        </div>
    </header>
</template>
