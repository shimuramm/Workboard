<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, onMounted, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHead from '@/components/PageHead.vue';
import ShareCardView from '@/components/ShareCard.vue';
import { fileSize, monthDay } from '@/lib/format';
import { kindOf } from '@/lib/share';
import type { FolderCrumb, Kind, ShareCard } from '@/lib/share';
import { u } from '@/lib/url';

const MarkdownView = defineAsyncComponent(
    () => import('@/components/MarkdownView.vue'),
);

type Detail = ShareCard & {
    byBacklogId: number | null;
    updated: string | null;
    text: string | null;
    markdown: boolean;
    preview: 'html' | 'image' | 'video' | null;
    previewUrl: string | null;
    downloadUrl: string | null;
    canEdit: boolean;
};

const { share, trail } = defineProps<{
    share: Detail;
    others: ShareCard[];
    trail: FolderCrumb[];
}>();

const place = computed(() => trail[trail.length - 1] ?? null);

const HOWTO: Record<Kind, string> = {
    template: 'ダウンロードして、案件や制作データの土台として使います。',
    manual: '内容を読んで使います。コピーして手元に置くこともできます。',
    prompt: '文面をコピーして、Claude への依頼に貼り付けます。',
    other: '説明を読んで、ファイルやリンク先を確認してください。',
    work: 'ダウンロードしたファイルを、そのまま案件のフォルダに置いて使えます。',
    claude_md: '内容をコピーして、自分の CLAUDE.md に貼り付けます。',
    skill: 'ダウンロードして、.claude/skills/ のフォルダに置きます。',
    link: 'リンクを開くか、書かれた内容を読んで使います。',
};

const frameKey = ref(0);
const copied = ref(false);
const mounted = ref(false);
const iconBroken = ref(false);
const icon = ref<HTMLImageElement | null>(null);
const isDoc = computed(
    () =>
        share.markdown ||
        ['claude_md', 'skill', 'prompt', 'manual'].includes(share.kind),
);
const fileLabel = computed(
    () => share.fileName ?? (share.kind === 'claude_md' ? 'CLAUDE.md' : ''),
);

function toggleFavorite() {
    router.post(
        u(`/shares/${share.id}/favorite`),
        {},
        { preserveScroll: true },
    );
}

function destroy() {
    if (window.confirm(`「${share.title}」を削除しますか？`)) {
        router.delete(u(`/shares/${share.id}`));
    }
}

onMounted(() => {
    mounted.value = true;
    iconBroken.value = !!icon.value?.complete && icon.value.naturalWidth === 0;
});

async function copy() {
    if (share.text === null) {
        return;
    }

    await navigator.clipboard.writeText(share.text);
    copied.value = true;
    window.setTimeout(() => (copied.value = false), 2000);
}
</script>

<template>
    <PageHead :title="share.title" />

    <div>
        <Link
            :href="u(place ? `/shares/folders/${place.id}` : '/shares')"
            class="c-text-btn"
            ><Icon name="back" />{{
                place ? `${place.name} に戻る` : '共有広場に戻る'
            }}</Link
        >
    </div>

    <div class="p-show__head">
        <div class="p-show__head-main">
            <span class="p-show__tags">
                <span class="c-kind p-show__kind" :class="`is-${share.kind}`"
                    ><Icon :name="kindOf(share.kind).icon" :size="14" />{{
                        kindOf(share.kind).label
                    }}</span
                >
            </span>
            <h1 class="p-show__title">{{ share.title }}</h1>
        </div>
        <div class="p-show__actions">
            <button
                type="button"
                class="c-btn p-show__favorite"
                :class="{ 'is-fav': share.favorite }"
                :aria-pressed="share.favorite"
                @click="toggleFavorite"
            >
                <Icon name="star" :size="16" class="c-fav-star" />{{
                    share.favorite ? 'お気に入り済み' : 'お気に入り'
                }}
            </button>
            <template v-if="share.canEdit">
                <Link
                    :href="u(`/shares/${share.id}/edit`)"
                    class="c-btn p-show__tool"
                    aria-label="内容を編集"
                    title="内容を編集"
                    ><Icon name="edit" :size="16"
                /></Link>
                <button
                    type="button"
                    class="c-btn p-show__tool p-show__tool--danger"
                    aria-label="削除"
                    title="削除"
                    @click="destroy"
                >
                    <Icon name="trash" :size="16" />
                </button>
            </template>
            <a
                v-if="share.kind === 'link' && share.url"
                :href="share.url"
                target="_blank"
                rel="noopener noreferrer"
                class="c-btn c-btn--primary"
                >リンクを開く</a
            >
            <a
                v-else-if="share.downloadUrl"
                :href="share.downloadUrl"
                class="c-btn c-btn--primary"
                >ダウンロード</a
            >
            <a
                v-else-if="share.url"
                :href="share.url"
                target="_blank"
                rel="noopener noreferrer"
                class="c-btn c-btn--primary"
                >リンクを開く</a
            >
        </div>
    </div>

    <div class="p-show__cols">
        <div class="p-show__main">
            <section v-if="share.kind === 'work'" class="c-card p-show__panel">
                <div class="p-show__bar">
                    <h2 class="p-show__bar-title">プレビュー</h2>
                    <span class="p-show__bar-file"></span>
                    <template
                        v-if="share.preview === 'html' && share.previewUrl"
                    >
                        <button
                            type="button"
                            class="c-btn c-btn--small"
                            @click="frameKey++"
                        >
                            もう一度再生
                        </button>
                        <a
                            :href="share.previewUrl"
                            target="_blank"
                            rel="noopener"
                            class="c-btn c-btn--small"
                            >別の画面で開く</a
                        >
                    </template>
                </div>
                <div class="p-show__stage">
                    <iframe
                        v-if="share.preview === 'html' && share.previewUrl"
                        :key="frameKey"
                        :src="share.previewUrl"
                        :title="`${share.title} のプレビュー`"
                        sandbox="allow-scripts"
                        referrerpolicy="no-referrer"
                    ></iframe>
                    <img
                        v-else-if="
                            share.preview === 'image' && share.previewUrl
                        "
                        :src="share.previewUrl"
                        :alt="share.title"
                    />
                    <video
                        v-else-if="
                            share.preview === 'video' && share.previewUrl
                        "
                        :src="share.previewUrl"
                        controls
                    ></video>
                    <div v-else class="p-show__stage-none">
                        この形式はここでは再生できません。ダウンロードして確認してください。
                    </div>
                </div>
            </section>

            <section v-if="share.text !== null" class="c-card p-show__panel">
                <div class="p-show__bar">
                    <h2 v-if="!isDoc" class="p-show__bar-title">コード</h2>
                    <span class="p-show__bar-file u-mono">{{ fileLabel }}</span>
                    <button
                        type="button"
                        class="c-btn c-btn--small"
                        @click="copy"
                    >
                        {{
                            copied
                                ? 'コピーしました'
                                : isDoc
                                  ? '内容をコピー'
                                  : 'コードをコピー'
                        }}
                    </button>
                </div>
                <MarkdownView
                    v-if="share.markdown && mounted"
                    :id="`share-${share.id}`"
                    :text="share.text"
                    class="p-show__markdown"
                />
                <pre
                    v-else
                    class="p-show__text u-mono"
                    :class="{ 'is-doc': isDoc }"
                    >{{ share.text }}</pre>
            </section>
        </div>

        <div class="p-show__aside">
            <section class="c-card p-show__info">
                <div v-if="share.description">
                    <h2>説明</h2>
                    <div>{{ share.description }}</div>
                </div>
                <div>
                    <h2>使い方</h2>
                    <div>{{ HOWTO[share.kind] }}</div>
                </div>
            </section>
            <dl class="c-card p-show__meta">
                <div v-if="share.fileName">
                    <dt>ファイル</dt>
                    <dd class="u-mono">
                        {{ share.fileName }} ・ {{ fileSize(share.fileSize) }}
                    </dd>
                </div>
                <div v-if="share.url">
                    <dt>URL</dt>
                    <dd>{{ share.url }}</dd>
                </div>
                <div>
                    <dt>登録者</dt>
                    <dd class="p-show__by">
                        <img
                            v-if="share.byBacklogId && !iconBroken"
                            ref="icon"
                            :src="u(`/board/icon/${share.byBacklogId}`)"
                            width="28"
                            height="28"
                            alt=""
                            class="c-avatar c-avatar--image"
                            @error="iconBroken = true"
                        />
                        <span v-else class="c-avatar" aria-hidden="true">{{
                            share.by.slice(0, 1)
                        }}</span>
                        {{ share.by }}
                    </dd>
                </div>
                <div>
                    <dt>登録日</dt>
                    <dd>{{ monthDay(share.date) }}</dd>
                </div>
                <div v-if="share.updated">
                    <dt>最終更新日</dt>
                    <dd>{{ monthDay(share.updated) }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <section v-if="others.length" class="p-share__section">
        <h2 class="p-share__h2">ほかの共有物</h2>
        <div class="c-share-grid">
            <ShareCardView
                v-for="other in others"
                :key="other.id"
                :share="other"
            />
        </div>
    </section>
</template>
