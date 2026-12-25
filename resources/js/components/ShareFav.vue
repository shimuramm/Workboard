<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import type { ShareCard } from '@/lib/share';
import { u } from '@/lib/url';

const { share } = defineProps<{ share: ShareCard }>();

function toggleFavorite() {
    router.post(
        u(`/shares/${share.id}/favorite`),
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <button
        type="button"
        class="c-fav"
        :class="{ 'is-on': share.favorite }"
        :aria-label="
            share.favorite ? 'お気に入りから外す' : 'お気に入りに入れる'
        "
        :aria-pressed="share.favorite"
        @click="toggleFavorite"
    >
        <Icon name="star" :size="14" />{{ share.favorites }}
    </button>
</template>
