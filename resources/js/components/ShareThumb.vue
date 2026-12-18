<script setup lang="ts">
import Icon from '@/components/Icon.vue';
import { host, kindOf } from '@/lib/share';
import type { Kind } from '@/lib/share';

const { kind } = defineProps<{
    kind: Kind;
    pinned: boolean;
    coverUrl: string | null;
    fileName: string | null;
    snippet: string | null;
    command: string | null;
    url: string | null;
}>();
</script>

<template>
    <span class="c-thumb" :class="`is-${kind}`">
        <img
            v-if="kind === 'work' && coverUrl"
            :src="coverUrl"
            alt=""
            class="c-thumb__cover"
        />
        <span v-else-if="kind === 'work'" class="c-thumb__art u-mono">{{
            fileName
        }}</span>
        <span v-else-if="kind === 'claude_md'" class="c-thumb__paper u-mono">{{
            snippet
        }}</span>
        <span v-else-if="kind === 'skill'" class="c-thumb__art is-column">
            <span class="c-thumb__command u-mono">{{ command }}</span>
            <span class="c-thumb__file u-mono">SKILL.md</span>
        </span>
        <span v-else class="c-thumb__art"
            ><Icon name="link" :size="40" /><b>{{ host(url) }}</b></span
        >
        <span class="c-kind c-thumb__kind"
            ><Icon :name="kindOf(kind).icon" :size="14" />{{
                kindOf(kind).label
            }}</span
        >
        <span v-if="pinned" class="c-pin c-thumb__pin"
            ><Icon name="pin" :size="14" />固定</span
        >
    </span>
</template>
