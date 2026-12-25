<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import ShareFav from '@/components/ShareFav.vue';
import ShareThumb from '@/components/ShareThumb.vue';
import { monthDay } from '@/lib/format';
import { kindOf } from '@/lib/share';
import type { ShareCard } from '@/lib/share';
import { u } from '@/lib/url';

const { share } = defineProps<{ share: ShareCard }>();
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
            <span class="c-share-card__head">
                <span class="c-kind-icon" :title="kindOf(share.kind).label"
                    ><Icon :name="kindOf(share.kind).icon" :size="12"
                /></span>
                <Link
                    :href="u(`/shares/${share.id}`)"
                    class="c-share-card__title u-ellipsis"
                    >{{ share.title }}</Link
                >
            </span>
            <span class="c-share-card__desc u-ellipsis">{{
                share.description
            }}</span>
            <span class="c-share-card__foot">
                <span class="c-share-card__by u-ellipsis"
                    >{{ share.by }} ・ {{ monthDay(share.date) }}</span
                >
                <ShareFav :share="share" />
            </span>
        </div>
    </article>
</template>
