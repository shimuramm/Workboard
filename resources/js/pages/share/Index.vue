<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHead from '@/components/PageHead.vue';
import SlideGroup from '@/components/SlideGroup.vue';
import ShareCardView from '@/components/ShareCard.vue';
import { KINDS } from '@/lib/share';
import type { FolderCrumb, FolderRow, Kind, ShareCard } from '@/lib/share';
import { u } from '@/lib/url';

const { shares, favorites, tree, folder } = defineProps<{
    shares: ShareCard[];
    favorites: ShareCard[];
    tree: (FolderRow & { count: number })[];
    total: number;
    folder: {
        id: number;
        name: string;
        parentId: number | null;
        trail: FolderCrumb[];
        canEdit: boolean;
        targets: FolderRow[];
    } | null;
}>();

const tab = ref<Kind | 'all'>('all');
const favoriteOnly = ref(false);
const query = ref('');

const source = computed(() => (favoriteOnly.value ? favorites : shares));
const tabs = [
    { value: 'all' as const, label: 'すべて' },
    ...KINDS.map((kind) => ({
        value: kind.value,
        label: kind.label,
    })),
];

function matches(share: ShareCard): boolean {
    const word = query.value.trim().toLowerCase();

    return (
        (tab.value === 'all' || share.kind === tab.value) &&
        (word === '' ||
            [share.title, share.description ?? '', share.by].some((text) =>
                text.toLowerCase().includes(word),
            ))
    );
}

const shown = computed(() => source.value.filter(matches));
const OPENED_KEY = 'workboard.shares.opened';
const opened = ref<number[]>([]);
const rows = computed(() => {
    const list: ((typeof tree)[number] & { parent: boolean })[] = [];
    let hidden: number | null = null;

    tree.forEach((row, i) => {
        if (hidden !== null && row.depth > hidden) {
            return;
        }

        hidden = opened.value.includes(row.id) ? null : row.depth;
        list.push({
            ...row,
            parent: (tree[i + 1]?.depth ?? 0) > row.depth,
        });
    });

    return list;
});

function fold(id: number) {
    opened.value = opened.value.includes(id)
        ? opened.value.filter((item) => item !== id)
        : [...opened.value, id];
    window.sessionStorage.setItem(OPENED_KEY, JSON.stringify(opened.value));
}

onMounted(() => {
    const path = (folder?.trail ?? []).slice(0, -1).map((crumb) => crumb.id);

    try {
        const saved: unknown = JSON.parse(
            window.sessionStorage.getItem(OPENED_KEY) ?? '[]',
        );

        opened.value = [
            ...new Set([...(Array.isArray(saved) ? saved : []), ...path]),
        ];
    } catch {
        opened.value = path;
    }
});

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

    <div class="p-share__cols">
        <nav class="c-card p-share__tree" aria-label="フォルダ">
            <Link
                :href="u('/shares')"
                class="p-share__node p-share__node--all"
                :class="{ 'is-on': !folder }"
            >
                <Icon name="folder" :size="16" />
                <span class="p-share__node-name u-ellipsis">すべての場所</span>
                <span class="p-share__node-count">{{ total }}</span>
            </Link>
            <div
                v-for="row in rows"
                :key="row.id"
                class="p-share__node"
                :class="{ 'is-on': folder?.id === row.id }"
                :style="{ paddingLeft: `${4 + row.depth * 20}px` }"
            >
                <button
                    v-if="row.parent"
                    type="button"
                    class="p-share__fold"
                    :class="{ 'is-folded': !opened.includes(row.id) }"
                    :aria-expanded="opened.includes(row.id)"
                    :aria-label="`${row.name} の中を${opened.includes(row.id) ? '閉じる' : '開く'}`"
                    @click="fold(row.id)"
                >
                    <Icon name="down" :size="14" />
                </button>
                <span v-else class="p-share__fold"></span>
                <Link
                    :href="u(`/shares/folders/${row.id}`)"
                    class="p-share__node-link"
                >
                    <Icon name="folder" :size="16" />
                    <span class="p-share__node-name u-ellipsis">{{
                        row.name
                    }}</span>
                    <span class="p-share__node-count">{{ row.count }}</span>
                </Link>
            </div>
            <form
                v-if="mode === 'create'"
                class="p-share__create"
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
                <span v-if="folderForm.errors.name" class="p-form__error">{{
                    folderForm.errors.name
                }}</span>
                <span class="p-share__create-foot">
                    <button
                        type="submit"
                        class="c-btn c-btn--small c-btn--primary"
                        :disabled="folderForm.processing"
                    >
                        作成
                    </button>
                    <button
                        type="button"
                        class="c-btn c-btn--small"
                        @click="mode = 'none'"
                    >
                        キャンセル
                    </button>
                </span>
            </form>
            <button
                v-else
                type="button"
                class="p-share__node p-share__node--add"
                @click="open('create')"
            >
                <Icon name="folder-plus" :size="16" />
                <span class="p-share__node-name u-ellipsis">{{
                    folder ? 'この中にフォルダを作成' : 'フォルダを作成'
                }}</span>
            </button>
        </nav>

        <section class="p-share__main">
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
                    </button>
                </SlideGroup>
                <button
                    type="button"
                    class="c-btn c-btn--small p-share__favorite"
                    :class="{ 'is-on': favoriteOnly }"
                    :aria-pressed="favoriteOnly"
                    @click="favoriteOnly = !favoriteOnly"
                >
                    <Icon name="star" :size="16" class="c-fav-star" />お気に入り
                </button>
            </div>
            <div v-if="folder && !favoriteOnly" class="p-share__place">
                <nav class="p-share__trail" aria-label="今いる場所">
                    <Link :href="u('/shares')">共有広場</Link>
                    <template
                        v-for="(crumb, i) in folder.trail"
                        :key="crumb.id"
                    >
                        <Icon name="right" :size="12" />
                        <b v-if="i === folder.trail.length - 1">{{
                            crumb.name
                        }}</b>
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
                            <select
                                v-model="folderForm.parent_id"
                                aria-label="移動先"
                            >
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
                            v-if="
                                folderForm.errors.name ||
                                folderForm.errors.parent_id
                            "
                            class="p-form__error"
                            >{{
                                folderForm.errors.name ||
                                folderForm.errors.parent_id
                            }}</span
                        >
                    </form>
                    <h1 v-else class="p-share__place-title">
                        {{ folder.name }}
                    </h1>
                    <template
                        v-if="
                            folder.canEdit &&
                            mode !== 'rename' &&
                            mode !== 'move'
                        "
                    >
                        <button
                            type="button"
                            class="c-btn p-share__tool"
                            aria-label="名前を変える"
                            title="名前を変える"
                            @click="open('rename')"
                        >
                            <Icon name="edit" :size="16" />
                        </button>
                        <button
                            type="button"
                            class="c-btn p-share__tool"
                            aria-label="移動する"
                            title="移動する"
                            @click="open('move')"
                        >
                            <Icon name="move" :size="16" />
                        </button>
                        <button
                            type="button"
                            class="c-btn p-share__tool p-share__tool--danger"
                            aria-label="削除"
                            title="削除"
                            @click="removeFolder"
                        >
                            <Icon name="trash" :size="16" />
                        </button>
                    </template>
                </div>
            </div>
            <h2 v-if="favoriteOnly" class="p-share__title">お気に入り</h2>
            <div v-if="shown.length" class="c-share-grid">
                <ShareCardView
                    v-for="share in shown"
                    :key="share.id"
                    :share="share"
                />
            </div>
            <div
                v-else-if="source.length > 0 && shown.length === 0"
                class="p-share__empty"
            >
                当てはまるものがありません。
            </div>
            <div v-else-if="favoriteOnly" class="p-share__empty">
                お気に入りに登録したものはまだありません。
            </div>
            <div v-else-if="folder" class="p-share__empty">
                このフォルダにはまだ何もありません。右上の「アップロード」から、この中に登録できます。
            </div>
        </section>
    </div>
</template>
