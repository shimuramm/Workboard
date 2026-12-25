<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import { ago } from '@/lib/format';
import { kindOf } from '@/lib/share';
import type { FolderCard } from '@/lib/share';
import { u } from '@/lib/url';

const { folder } = defineProps<{ folder: FolderCard }>();
</script>

<template>
    <Link :href="u(`/shares/folders/${folder.id}`)" class="c-folder">
        <span class="c-folder__tab"></span>
        <span class="c-folder__body">
            <span
                v-for="(thumb, i) in folder.thumbs"
                :key="i"
                class="c-folder__thumb"
                :class="`is-${thumb.kind}`"
            >
                <img v-if="thumb.coverUrl" :src="thumb.coverUrl" alt="" />
                <Icon v-else :name="kindOf(thumb.kind).icon" :size="18" />
            </span>
            <span
                v-for="n in 4 - folder.thumbs.length"
                :key="`empty-${n}`"
                class="c-folder__thumb is-empty"
            ></span>
        </span>
        <span class="c-folder__name u-ellipsis">{{ folder.name }}</span>
        <span class="c-folder__meta u-ellipsis"
            >{{ folder.count ? `${folder.count}件` : 'まだ空です'
            }}<template v-if="folder.folders">
                ・ フォルダ {{ folder.folders }}</template
            >
            ・ {{ ago(folder.updated) }}</span
        >
    </Link>
</template>
