<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import {
    computed,
    defineAsyncComponent,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import Icon from '@/components/Icon.vue';
import PageHead from '@/components/PageHead.vue';
import ShareThumb from '@/components/ShareThumb.vue';
import { fileSize } from '@/lib/format';
import { KINDS, kindOf } from '@/lib/share';
import type { FolderRow, Kind } from '@/lib/share';
import { u } from '@/lib/url';

type Source = 'file' | 'markdown';

const MarkdownEditor = defineAsyncComponent(
    () => import('@/components/MarkdownEditor.vue'),
);

type Editing = {
    id: number;
    kind: Kind;
    title: string;
    description: string | null;
    url: string | null;
    body: string | null;
    fileName: string | null;
    fileSize: number | null;
    coverUrl: string | null;
};

const { share, maxMb, folders, folderId } = defineProps<{
    share: Editing | null;
    maxMb: number;
    folders: FolderRow[];
    folderId: number | null;
}>();

const COVER_MAX_MB = 5;

const FILE_HINT: Record<Kind, string> = {
    work: `HTML・画像・動画・ZIP など。1ファイル ${maxMb}MB まで`,
    claude_md: `CLAUDE.md などの Markdown ファイル。1ファイル ${maxMb}MB まで`,
    skill: `Skills のフォルダを ZIP にしたもの、または SKILL.md。1ファイル ${maxMb}MB まで`,
    link: '',
    template: `ZIP・PSD・Figma の書き出し・動画のプリセットなど。1ファイル ${maxMb}MB まで`,
    manual: `Markdown・PDF など。1ファイル ${maxMb}MB まで`,
    prompt: `Markdown やテキストのファイル。1ファイル ${maxMb}MB まで`,
    other: `1ファイル ${maxMb}MB まで`,
};

const MARKDOWN_HINT: Record<Kind, string> = {
    work: '作ったものの説明や使い方を書きます',
    claude_md: '# 共通ルール …',
    skill: 'SKILL.md の内容を書きます',
    link: 'URL やメモを書きます。URL はいくつでも並べられます',
    template: 'ひな形の文面を書きます',
    manual: '手順や仕様、ルールなどを書きます',
    prompt: 'うまくいった頼み方をそのまま貼ります',
    other: '',
};

const SOURCES: { value: Source; label: string }[] = [
    { value: 'file', label: 'ファイル' },
    { value: 'markdown', label: 'テキストエディタ' },
];

const WRITTEN: Kind[] = ['manual', 'prompt', 'claude_md'];

const form = useForm<{
    kind: Kind;
    title: string;
    description: string;
    url: string;
    body: string;
    file: File | null;
    cover: File | null;
    folder_id: number | null;
}>({
    kind: share?.kind ?? 'work',
    title: share?.title ?? '',
    description: share?.description ?? '',
    url: share?.url ?? '',
    body: share?.body ?? '',
    file: null,
    cover: null,
    folder_id: folderId,
});

const source = ref<Source>(
    share
        ? share.body
            ? 'markdown'
            : 'file'
        : WRITTEN.includes(form.kind)
          ? 'markdown'
          : 'file',
);
const chosen = ref(share !== null);
const mounted = ref(false);
const coverPreview = ref<string | null>(share?.coverUrl ?? null);
const over = ref(false);
const heading = computed(() => (share ? '内容を編集' : 'アップロード'));
const backHref = computed(() =>
    share
        ? u(`/shares/${share.id}`)
        : u(folderId ? `/shares/folders/${folderId}` : '/shares'),
);
const written = computed(
    () => source.value === 'markdown' || form.kind === 'link',
);
const fileName = computed(() =>
    written.value ? null : (form.file?.name ?? share?.fileName ?? null),
);
const fileBytes = computed(() => form.file?.size ?? share?.fileSize ?? null);
const userName = computed(() => usePage().props.auth.user?.name ?? '');

const command = computed(() => {
    const name = (fileName.value ?? 'skill').replace(/\.[^.]+$/, '');

    return `/${name}`;
});

function revoke() {
    if (coverPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(coverPreview.value);
    }
}

function tooLarge(file: File | null, mb: number) {
    return !!file && file.size > mb * 1024 * 1024;
}

function pickFile(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    over.value = false;
    form.clearErrors('file');

    if (tooLarge(file, maxMb)) {
        input.value = '';
        form.setError(
            'file',
            `ファイルが大きすぎます。1ファイル ${maxMb}MB までです`,
        );
        return;
    }

    form.file = file;
}

function pickCover(event: Event) {
    const input = event.target as HTMLInputElement;
    let file = input.files?.[0] ?? null;

    form.clearErrors('cover');

    if (tooLarge(file, COVER_MAX_MB)) {
        input.value = '';
        form.setError(
            'cover',
            `画像が大きすぎます。${COVER_MAX_MB}MB までです`,
        );
        file = null;
    }

    revoke();
    form.cover = file;
    coverPreview.value = file
        ? URL.createObjectURL(file)
        : (share?.coverUrl ?? null);
}

function pickSource(value: Source) {
    source.value = value;
    chosen.value = true;
}

function submit() {
    form.transform((data) => ({
        ...data,
        source: written.value ? 'markdown' : 'file',
        body: written.value ? data.body : '',
        file: written.value ? null : data.file,
    })).post(share ? u(`/shares/${share.id}`) : u('/shares'), {
        forceFormData: true,
    });
}

watch(
    () => form.kind,
    (kind) => {
        if (!chosen.value && !form.file && !form.body) {
            source.value = WRITTEN.includes(kind) ? 'markdown' : 'file';
        }
    },
);

onMounted(() => (mounted.value = true));
onBeforeUnmount(revoke);
</script>

<template>
    <PageHead :title="heading" />

    <div class="p-form__head">
        <Link :href="backHref" class="c-text-btn"
            ><Icon name="back" />{{
                share
                    ? '共有物に戻る'
                    : folderId
                      ? 'フォルダに戻る'
                      : '共有広場に戻る'
            }}</Link
        >
        <h1 class="p-form__title">{{ heading }}</h1>
    </div>

    <form class="p-form__cols" @submit.prevent="submit">
        <div class="p-form__main">
            <section v-if="folders.length" class="c-card p-form__rows">
                <div class="p-form__row">
                    <label class="p-form__row-main">
                        <span class="p-form__label">置き場所</span>
                        <span class="p-form__place">
                            <Icon name="folder" :size="16" />
                            <select v-model="form.folder_id">
                                <option :value="null">
                                    共有広場の直下（フォルダに入れない）
                                </option>
                                <option
                                    v-for="row in folders"
                                    :key="row.id"
                                    :value="row.id"
                                >
                                    共有広場 › {{ row.path }}
                                </option>
                            </select>
                            <Icon name="down" :size="14" />
                        </span>
                    </label>
                    <span v-if="form.errors.folder_id" class="p-form__error">{{
                        form.errors.folder_id
                    }}</span>
                </div>
            </section>
            <section class="c-card p-form__box">
                <h2 class="p-form__label">
                    種類<span class="p-form__req" aria-label="必須">※</span>
                </h2>
                <div class="p-form__kinds">
                    <button
                        v-for="kind in KINDS"
                        :key="kind.value"
                        type="button"
                        class="p-form__kind"
                        :class="{ 'is-on': form.kind === kind.value }"
                        :aria-pressed="form.kind === kind.value"
                        @click="form.kind = kind.value"
                    >
                        <span class="c-kind-icon c-kind-icon--large"
                            ><Icon :name="kind.icon" :size="18"
                        /></span>
                        <span class="p-form__kind-text">
                            <b>{{ kind.label }}</b>
                            <span class="p-form__hint">{{ kind.hint }}</span>
                        </span>
                    </button>
                </div>
                <span v-if="form.errors.kind" class="p-form__error">{{
                    form.errors.kind
                }}</span>
            </section>

            <section class="c-card p-form__box">
                <div class="p-form__source">
                    <h2 class="p-form__label">
                        内容<span
                            v-if="form.kind !== 'other' && form.kind !== 'link'"
                            class="p-form__req"
                            aria-label="必須"
                            >※</span
                        >
                    </h2>
                    <div
                        v-if="form.kind !== 'link'"
                        class="c-seg"
                        role="tablist"
                        aria-label="投稿の方法"
                    >
                        <button
                            v-for="item in SOURCES"
                            :key="item.value"
                            type="button"
                            role="tab"
                            class="c-seg__item"
                            :class="{ 'is-on': source === item.value }"
                            :aria-selected="source === item.value"
                            @click="pickSource(item.value)"
                        >
                            {{ item.label }}
                        </button>
                    </div>
                </div>
                <template v-if="written">
                    <MarkdownEditor
                        v-if="mounted"
                        v-model="form.body"
                        :placeholder="MARKDOWN_HINT[form.kind]"
                    />
                    <span v-if="form.errors.body" class="p-form__error">{{
                        form.errors.body
                    }}</span>
                    <span v-if="share?.fileName" class="p-form__hint"
                        >保存すると、いまのファイル（{{
                            share.fileName
                        }}）は外れます</span
                    >
                </template>
                <template v-else>
                    <div v-if="fileName" class="p-form__file">
                        <span class="c-kind-icon c-kind-icon--large"
                            ><Icon :name="kindOf(form.kind).icon" :size="18"
                        /></span>
                        <span class="p-form__file-text">
                            <b class="u-ellipsis">{{ fileName }}</b>
                            <small>{{ fileSize(fileBytes) }}</small>
                        </span>
                        <label class="p-form__link">
                            選び直す
                            <input
                                type="file"
                                aria-label="ファイルを選び直す"
                                @change="pickFile"
                            />
                        </label>
                        <button
                            v-if="form.file"
                            type="button"
                            class="p-form__link"
                            @click="form.file = null"
                        >
                            外す
                        </button>
                    </div>
                    <div
                        v-else
                        class="p-form__drop"
                        :class="{ 'is-over': over }"
                        @dragenter="over = true"
                        @dragleave="over = false"
                    >
                        <Icon name="upload" :size="22" />
                        <strong>ファイルをここに置く、または選ぶ</strong>
                        <span class="p-form__hint">{{
                            FILE_HINT[form.kind]
                        }}</span>
                        <input
                            type="file"
                            aria-label="ファイル"
                            @change="pickFile"
                        />
                    </div>
                    <span v-if="form.errors.file" class="p-form__error">{{
                        form.errors.file
                    }}</span>
                    <span v-if="share?.body && form.file" class="p-form__hint"
                        >保存すると、いまテキストエディタに書いた内容は外れます</span
                    >
                </template>
            </section>

            <section class="c-card p-form__rows">
                <div
                    v-if="form.kind === 'link' || form.kind === 'other'"
                    class="p-form__row"
                >
                    <label class="p-form__row-main">
                        <span class="p-form__label">URL</span>
                        <input
                            v-model="form.url"
                            type="url"
                            class="p-form__input"
                            placeholder="https://"
                        />
                    </label>
                    <span v-if="form.errors.url" class="p-form__error">{{
                        form.errors.url
                    }}</span>
                </div>
                <div class="p-form__row">
                    <label class="p-form__row-main">
                        <span class="p-form__label"
                            >タイトル<span class="p-form__req" aria-label="必須"
                                >※</span
                            ></span
                        >
                        <input
                            v-model="form.title"
                            type="text"
                            class="p-form__input"
                            maxlength="100"
                            placeholder="一覧に出る名前"
                            required
                        />
                    </label>
                    <span v-if="form.errors.title" class="p-form__error">{{
                        form.errors.title
                    }}</span>
                </div>
                <div class="p-form__row">
                    <label class="p-form__row-main">
                        <span class="p-form__label">説明</span>
                        <input
                            v-model="form.description"
                            type="text"
                            class="p-form__input"
                            maxlength="200"
                            placeholder="一覧のカードに1行で出ます"
                        />
                    </label>
                    <span
                        v-if="form.errors.description"
                        class="p-form__error"
                        >{{ form.errors.description }}</span
                    >
                </div>
                <div v-if="form.kind === 'work'" class="p-form__row">
                    <div class="p-form__row-main">
                        <span class="p-form__label">見出し画像</span>
                        <span class="p-form__row-note">{{
                            coverPreview
                                ? `一覧の見本にこの画像が出ます。${COVER_MAX_MB}MB まで`
                                : `付けない場合は種類の見本になります。${COVER_MAX_MB}MB まで`
                        }}</span>
                        <img
                            v-if="coverPreview"
                            :src="coverPreview"
                            alt=""
                            class="p-form__cover"
                        />
                        <label class="c-btn c-btn--small p-form__pick">
                            {{ coverPreview ? '画像を変える' : '画像を選ぶ' }}
                            <input
                                type="file"
                                accept="image/*"
                                aria-label="見出し画像"
                                @change="pickCover"
                            />
                        </label>
                    </div>
                    <span v-if="form.errors.cover" class="p-form__error">{{
                        form.errors.cover
                    }}</span>
                </div>
            </section>

            <div class="p-form__foot">
                <button
                    type="submit"
                    class="c-btn c-btn--primary"
                    :disabled="form.processing"
                >
                    {{
                        form.processing
                            ? '送信中…'
                            : share
                              ? '保存する'
                              : '登録する'
                    }}
                </button>
                <Link :href="backHref" class="c-btn">キャンセル</Link>
                <span v-if="!share" class="p-form__foot-note"
                    >登録後も、内容の編集と削除ができます</span
                >
            </div>
        </div>

        <aside class="p-form__side">
            <h2 class="p-form__side-title">一覧での見え方</h2>
            <div class="c-card c-share-card">
                <ShareThumb
                    :kind="form.kind"
                    :cover-url="coverPreview"
                    :file-name="fileName"
                    :snippet="
                        written
                            ? form.body.slice(0, 240) ||
                              '書いた内容がここに出ます'
                            : 'ファイルの冒頭がここに出ます'
                    "
                    :command="command"
                    :url="form.url"
                />
                <div class="c-share-card__body">
                    <span class="c-share-card__kind">
                        <span class="c-kind-icon"
                            ><Icon :name="kindOf(form.kind).icon" :size="12"
                        /></span>
                        {{ kindOf(form.kind).label }}
                    </span>
                    <span class="c-share-card__title u-ellipsis">{{
                        form.title || 'タイトル'
                    }}</span>
                    <span class="c-share-card__desc u-ellipsis">{{
                        form.description
                    }}</span>
                    <span class="c-share-card__foot"
                        ><span class="c-share-card__by u-ellipsis"
                            >{{ userName }} ・ 今日</span
                        ></span
                    >
                </div>
            </div>
            <p class="p-form__side-note">入力に合わせて、その場で変わります</p>
        </aside>
    </form>
</template>
