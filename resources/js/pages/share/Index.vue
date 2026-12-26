<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHead from '@/components/PageHead.vue';
import SlideGroup from '@/components/SlideGroup.vue';
import ShareCardView from '@/components/ShareCard.vue';
import ShareFolderView from '@/components/ShareFolder.vue';
import ShareFav from '@/components/ShareFav.vue';
import ShareThumb from '@/components/ShareThumb.vue';
import { monthDay } from '@/lib/format';
import { KINDS, kindOf } from '@/lib/share';
import type {
    FolderCard,
    FolderCrumb,
    FolderRow,
    Kind,
    ShareCard,
} from '@/lib/share';
import { u } from '@/lib/url';

const { shares, hero, folders, folder } = defineProps<{
    shares: ShareCard[];
    hero: ShareCard | null;
    folders: FolderCard[];
    folder: {
        id: number;
        name: string;
        parentId: number | null;
        trail: FolderCrumb[];
        canEdit: boolean;
        targets: FolderRow[];
    } | null;
}>();

const SORTS = [
    { value: 'new', label: '新しい順' },
    { value: 'favorite', label: 'お気に入りが多い順' },
] as const;

const tab = ref<Kind | 'all'>('all');
const favoriteOnly = ref(false);
const query = ref('');
const sort = ref<(typeof SORTS)[number]['value']>('new');

const tabs = computed(() => [
    { value: 'all' as const, label: 'すべて', count: shares.length },
    ...KINDS.map((kind) => ({
        value: kind.value,
        label: kind.label,
        count: shares.filter((s) => s.kind === kind.value).length,
    })),
]);

function matches(share: ShareCard): boolean {
    const word = query.value.trim().toLowerCase();

    return (
        (tab.value === 'all' || share.kind === tab.value) &&
        (!favoriteOnly.value || share.favorite) &&
        (word === '' ||
            [share.title, share.description ?? '', share.by].some((text) =>
                text.toLowerCase().includes(word),
            ))
    );
}

const shown = computed(() => shares.filter(matches));
const top = computed(() => (hero && matches(hero) ? hero : null));
const shownFolders = computed(() => {
    const word = query.value.trim().toLowerCase();

    return folders.filter(
        (item) => word === '' || item.name.toLowerCase().includes(word),
    );
});
const popular = computed(() =>
    shown.value
        .filter((share) => share.favorites > 0)
        .sort((a, b) => b.favorites - a.favorites)
        .slice(0, 4),
);
const rest = computed(() => {
    const list = shown.value.filter((share) => share.id !== top.value?.id);

    if (sort.value === 'favorite') {
        return list.sort((a, b) => b.favorites - a.favorites);
    }

    return list;
});
const listTitle = computed(() => {
    if (tab.value !== 'all') {
        return tabs.value.find((t) => t.value === tab.value)?.label ?? '';
    }

    if (folder) {
        return 'このフォルダのもの';
    }

    return folders.length ? 'フォルダに入れていないもの' : 'すべて';
});
const sortLabel = computed(
    () => SORTS.find((s) => s.value === sort.value)?.label ?? '',
);

const mode = ref<'none' | 'create' | 'rename' | 'move'>('none');
const folderForm = useForm<{ name: string; parent_id: number | null }>({
    name: '',
    parent_id: null,
});

function open(next: 'create' | 'rename' | 'move') {
    folderForm.clearErrors();
    folderForm.name = next === 'create' ? '' : (folder?.name ?? '');
    folderForm.parent_id =
        next === 'create' ? (folder?.id ?? null) : (folder?.parentId ?? null);
    mode.value = next;
}

function saveFolder() {
    const url =
        mode.value === 'create'
            ? u('/shares/folders')
            : u(`/shares/folders/${folder?.id}`);

    folderForm.post(url, {
        preserveScroll: true,
        onSuccess: () => (mode.value = 'none'),
    });
}

function removeFolder() {
    if (
        folder &&
        window.confirm(
            `「${folder.name}」を削除しますか？中のものは1つ上の場所に移ります。`,
        )
    ) {
        router.delete(u(`/shares/folders/${folder.id}`));
    }
}
</script>

<template>
    <PageHead title="共有広場">
        <label class="c-search">
            <Icon name="search" :size="16" />
            <input
                v-model="query"
                type="search"
                aria-label="検索"
                placeholder="タイトル・登録者で検索"
            />
        </label>
        <Link
            :href="
                u(
                    folder
                        ? `/shares/create?folder=${folder.id}`
                        : '/shares/create',
                )
            "
            class="c-btn c-btn--primary"
            ><Icon name="upload" :size="16" />アップロード</Link
        >
    </PageHead>

    <div v-if="folder" class="p-share__place">
        <nav class="p-share__trail" aria-label="今いる場所">
            <Link :href="u('/shares')">共有広場</Link>
            <template v-for="(crumb, i) in folder.trail" :key="crumb.id">
                <Icon name="right" :size="12" />
                <b v-if="i === folder.trail.length - 1">{{ crumb.name }}</b>
                <Link v-else :href="u(`/shares/folders/${crumb.id}`)">{{
                    crumb.name
                }}</Link>
            </template>
        </nav>
        <div class="p-share__place-head">
            <form
                v-if="mode === 'rename' || mode === 'move'"
                class="p-share__folder-form"
                @submit.prevent="saveFolder"
            >
                <input
                    v-if="mode === 'rename'"
                    v-model="folderForm.name"
                    type="text"
                    class="p-share__folder-input"
                    aria-label="フォルダ名"
                    maxlength="60"
                    required
                />
                <label v-else class="p-share__sort">
                    <select v-model="folderForm.parent_id" aria-label="移動先">
                        <option :value="null">共有広場の直下</option>
                        <option
                            v-for="row in folder.targets"
                            :key="row.id"
                            :value="row.id"
                        >
                            {{ row.path }}
                        </option>
                    </select>
                    <Icon name="down" :size="14" />
                </label>
                <button
                    type="submit"
                    class="c-btn c-btn--small c-btn--primary"
                    :disabled="folderForm.processing"
                >
                    {{ mode === 'rename' ? '保存する' : '移動する' }}
                </button>
                <button
                    type="button"
                    class="c-btn c-btn--small"
                    @click="mode = 'none'"
                >
                    キャンセル
                </button>
                <span
                    v-if="folderForm.errors.name || folderForm.errors.parent_id"
                    class="p-form__error"
                    >{{
                        folderForm.errors.name || folderForm.errors.parent_id
                    }}</span
                >
            </form>
            <h1 v-else class="p-share__place-title">{{ folder.name }}</h1>
            <template
                v-if="folder.canEdit && mode !== 'rename' && mode !== 'move'"
            >
                <button
                    type="button"
                    class="c-text-btn"
                    @click="open('rename')"
                >
                    名前を変える
                </button>
                <button type="button" class="c-text-btn" @click="open('move')">
                    移動する
                </button>
                <button
                    type="button"
                    class="c-text-btn c-text-btn--danger"
                    @click="removeFolder"
                >
                    削除
                </button>
            </template>
        </div>
    </div>

    <div class="p-share__bar">
        <SlideGroup class="c-seg" role="group" aria-label="種類">
            <button
                v-for="item in tabs"
                :key="item.value"
                type="button"
                class="c-seg__item"
                :class="{ 'is-on': tab === item.value }"
                :aria-pressed="tab === item.value"
                @click="tab = item.value"
            >
                {{ item.label }}
                <span class="c-seg__count">{{ item.count }}</span>
            </button>
        </SlideGroup>
    </div>

    <div v-if="top" class="p-share__top">
        <article class="c-card p-share__hero">
            <Link
                :href="u(`/shares/${top.id}`)"
                class="p-share__hero-thumb"
                :aria-label="top.title"
                tabindex="-1"
            >
                <ShareThumb
                    large
                    :kind="top.kind"
                    :pinned="top.pinned"
                    :cover-url="top.coverUrl"
                    :file-name="top.fileName"
                    :snippet="top.snippet"
                    :command="top.command"
                    :url="top.url"
                />
            </Link>
            <div class="p-share__hero-body">
                <p class="p-share__hero-kind">
                    <span class="c-kind-icon"
                        ><Icon :name="kindOf(top.kind).icon" :size="12"
                    /></span>
                    {{ kindOf(top.kind).label }} ・ 固定
                </p>
                <h2 class="p-share__hero-title">
                    <Link :href="u(`/shares/${top.id}`)">{{ top.title }}</Link>
                </h2>
                <p v-if="top.description" class="p-share__hero-desc">
                    {{ top.description }}
                </p>
                <div class="p-share__hero-foot">
                    <Link
                        :href="u(`/shares/${top.id}`)"
                        class="c-btn c-btn--primary"
                        >開く</Link
                    >
                    <ShareFav :share="top" />
                    <span class="p-share__hero-by"
                        >{{ top.by }} ・ {{ monthDay(top.date) }}</span
                    >
                </div>
            </div>
        </article>
        <aside v-if="popular.length" class="c-card p-share__popular">
            <h2 class="p-share__popular-title">
                <Icon name="star" :size="14" />よく使われているもの
            </h2>
            <ul class="p-share__popular-list">
                <li v-for="share in popular" :key="share.id">
                    <Link
                        :href="u(`/shares/${share.id}`)"
                        class="p-share__popular-item"
                    >
                        <span class="c-kind-icon c-kind-icon--large"
                            ><Icon :name="kindOf(share.kind).icon" :size="18"
                        /></span>
                        <span class="p-share__popular-text">
                            <span class="p-share__popular-name u-ellipsis">{{
                                share.title
                            }}</span>
                            <span class="p-share__popular-meta u-ellipsis"
                                >{{ kindOf(share.kind).label }} ・
                                {{ share.by }}</span
                            >
                        </span>
                        <span class="p-share__popular-count"
                            ><Icon name="star" :size="12" />{{
                                share.favorites
                            }}</span
                        >
                    </Link>
                </li>
            </ul>
        </aside>
    </div>

    <section class="p-share__section">
        <div class="p-share__list-head">
            <h2 class="p-share__title">
                フォルダ<small>{{ folders.length }}</small>
            </h2>
            <form
                v-if="mode === 'create'"
                class="p-share__folder-form"
                @submit.prevent="saveFolder"
            >
                <input
                    v-model="folderForm.name"
                    type="text"
                    class="p-share__folder-input"
                    aria-label="フォルダ名"
                    placeholder="フォルダ名"
                    maxlength="60"
                    required
                />
                <button
                    type="submit"
                    class="c-btn c-btn--small c-btn--primary"
                    :disabled="folderForm.processing"
                >
                    作る
                </button>
                <button
                    type="button"
                    class="c-btn c-btn--small"
                    @click="mode = 'none'"
                >
                    キャンセル
                </button>
            </form>
            <button
                v-else
                type="button"
                class="c-btn c-btn--small"
                @click="open('create')"
            >
                <Icon name="folder-plus" :size="16" />フォルダを作る
            </button>
        </div>
        <span
            v-if="mode === 'create' && folderForm.errors.name"
            class="p-form__error"
            >{{ folderForm.errors.name }}</span
        >
        <div
            v-if="shownFolders.length"
            class="c-share-grid c-share-grid--folders"
        >
            <ShareFolderView
                v-for="item in shownFolders"
                :key="item.id"
                :folder="item"
            />
        </div>
    </section>

    <section class="p-share__section">
        <div class="p-share__list-head">
            <h2 class="p-share__title">
                {{ listTitle }}<small>{{ sortLabel }}</small>
            </h2>
            <button
                type="button"
                class="c-switch"
                role="switch"
                :aria-checked="favoriteOnly"
                @click="favoriteOnly = !favoriteOnly"
            >
                お気に入りだけ
                <span class="c-switch__track"
                    ><span class="c-switch__knob"></span
                ></span>
            </button>
            <label class="p-share__sort">
                <select v-model="sort" aria-label="並び順">
                    <option v-for="s in SORTS" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </option>
                </select>
                <Icon name="down" :size="14" />
            </label>
        </div>
        <div v-if="rest.length" class="c-share-grid">
            <ShareCardView
                v-for="share in rest"
                :key="share.id"
                :share="share"
            />
        </div>
        <div
            v-else-if="shares.length === 0 && (folder || folders.length)"
            class="p-share__empty"
        >
            {{
                folder
                    ? 'このフォルダにはまだ何もありません。右上の「アップロード」から、この中に登録できます。'
                    : 'フォルダに入れていないものはありません。'
            }}
        </div>
        <div
            v-else-if="shares.length > 0 && shown.length === 0"
            class="p-share__empty"
        >
            当てはまるものがありません。
        </div>
    </section>
</template>
