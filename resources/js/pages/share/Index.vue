<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import ShareCardView from '@/components/ShareCard.vue';
import { KINDS } from '@/lib/share';
import type { Kind, ShareCard } from '@/lib/share';
import { u } from '@/lib/url';

const { shares } = defineProps<{ shares: ShareCard[] }>();

const tab = ref<Kind | 'all'>('all');
const favoriteOnly = ref(false);
const query = ref('');

const tabs = computed(() => [
    { value: 'all' as const, label: 'すべて', count: shares.length },
    ...KINDS.map((kind) => ({
        value: kind.value,
        label: kind.label,
        count: shares.filter((s) => s.kind === kind.value).length,
    })),
]);

const shown = computed(() => {
    const word = query.value.trim().toLowerCase();

    return shares.filter(
        (share) =>
            (tab.value === 'all' || share.kind === tab.value) &&
            (!favoriteOnly.value || share.favorite) &&
            (word === '' ||
                [share.title, share.description ?? '', share.by].some((text) =>
                    text.toLowerCase().includes(word),
                )),
    );
});

const pinned = computed(() => shown.value.filter((share) => share.pinned));
const rest = computed(() => shown.value.filter((share) => !share.pinned));
const listTitle = computed(
    () => tabs.value.find((t) => t.value === tab.value)?.label ?? 'すべて',
);
</script>

<template>
    <Head title="共有広場" />

    <div class="c-head">
        <div class="c-head__main">
            <h1 class="c-head__title">共有広場</h1>
            <div class="c-head__sub">
                Claude で作ったものや設定ファイルを、みんなで持ち寄る場所
            </div>
        </div>
        <label class="c-search">
            <Icon name="search" />
            <input
                v-model="query"
                type="search"
                aria-label="検索"
                placeholder="タイトル・登録者で検索"
            />
        </label>
        <Link :href="u('/shares/create')" class="c-btn c-btn--primary"
            ><Icon name="upload" />アップロード</Link
        >
    </div>

    <div class="c-chips">
        <button
            v-for="item in tabs"
            :key="item.value"
            type="button"
            class="c-btn"
            :class="{ 'is-on': tab === item.value }"
            :aria-pressed="tab === item.value"
            @click="tab = item.value"
        >
            {{ item.label }}
            <span class="p-share__tab-count">{{ item.count }}</span>
        </button>
        <button
            type="button"
            class="c-btn c-chips__end"
            :class="{ 'is-on': favoriteOnly }"
            :aria-pressed="favoriteOnly"
            @click="favoriteOnly = !favoriteOnly"
        >
            <Icon name="star" :size="14" />お気に入りだけ
        </button>
    </div>

    <section v-if="pinned.length" class="p-share__section">
        <h2 class="p-share__h2"><Icon name="pin" :size="14" />固定表示</h2>
        <div class="c-share-grid">
            <ShareCardView
                v-for="share in pinned"
                :key="share.id"
                :share="share"
            />
        </div>
    </section>

    <section class="p-share__section">
        <h2 class="p-share__h2">{{ listTitle }}<small>新しい順</small></h2>
        <div v-if="rest.length" class="c-share-grid">
            <ShareCardView
                v-for="share in rest"
                :key="share.id"
                :share="share"
            />
        </div>
        <div v-else-if="shares.length === 0" class="p-share__empty">
            まだ何も登録されていません。右上の「アップロード」から登録できます。
        </div>
        <div v-else-if="shown.length === 0" class="p-share__empty">
            当てはまるものがありません。
        </div>
    </section>
</template>
