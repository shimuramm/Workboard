<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import ShareThumb from '@/components/ShareThumb.vue';
import { monthDay } from '@/lib/format';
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
    <article class="c-card c-share-card">
        <Link
            :href="u(`/shares/${share.id}`)"
            :aria-label="share.title"
            tabindex="-1"
        >
            <ShareThumb
                :kind="share.kind"
                :pinned="share.pinned"
                :cover-url="share.coverUrl"
                :file-name="share.fileName"
                :snippet="share.snippet"
                :command="share.command"
                :url="share.url"
            />
        </Link>
        <div class="c-share-card__body">
            <Link
                :href="u(`/shares/${share.id}`)"
                class="c-share-card__title"
                >{{ share.title }}</Link
            >
            <span class="c-share-card__desc u-ellipsis">{{
                share.description
            }}</span>
            <span class="c-share-card__foot">
                <span class="c-share-card__by u-ellipsis"
                    >{{ share.by }} ・ {{ monthDay(share.date) }}</span
                >
                <button
                    type="button"
                    class="c-fav"
                    :class="{ 'is-on': share.favorite }"
                    :aria-label="
                        share.favorite
                            ? 'お気に入りから外す'
                            : 'お気に入りに入れる'
                    "
                    :aria-pressed="share.favorite"
                    @click="toggleFavorite"
                >
                    <Icon name="star" :size="14" />{{ share.favorites }}
                </button>
            </span>
        </div>
    </article>
</template>
