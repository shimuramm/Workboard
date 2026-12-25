<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHead from '@/components/PageHead.vue';
import ShareThumb from '@/components/ShareThumb.vue';
import { fileSize } from '@/lib/format';
import { KINDS, kindOf } from '@/lib/share';
import type { FolderRow, Kind } from '@/lib/share';
import { u } from '@/lib/url';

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
    pinned: boolean;
};

const { share, maxMb, folders, folderId } = defineProps<{
    share: Editing | null;
    maxMb: number;
    folders: FolderRow[];
    folderId: number | null;
}>();

const FILE_HINT: Record<Kind, string> = {
    work: `HTML・画像・動画・ZIP など。1ファイル ${maxMb}MB まで`,
    claude_md: 'CLAUDE.md などの Markdown ファイル',
    skill: 'Skills のフォルダを ZIP にしたもの、または SKILL.md',
    link: '',
    template: `ZIP・PSD・Figma の書き出し・動画のプリセットなど。1ファイル ${maxMb}MB まで`,
    manual: '',
    prompt: '',
    other: `1ファイル ${maxMb}MB まで`,
};

const PASTE: Partial<Record<Kind, { label: string; hint: string }>> = {
    manual: {
        label: '手順',
        hint: '1行に1つずつ、作業の順に書きます',
    },
    prompt: {
        label: 'プロンプトの文面',
        hint: 'うまくいった頼み方をそのまま貼ります',
    },
};

const form = useForm<{
    kind: Kind;
    title: string;
    description: string;
    url: string;
    body: string;
    file: File | null;
    cover: File | null;
    pinned: boolean;
    folder_id: number | null;
}>({
    kind: share?.kind ?? 'work',
    title: share?.title ?? '',
    description: share?.description ?? '',
    url: share?.url ?? '',
    body: share?.body ?? '',
    file: null,
    cover: null,
    pinned: share?.pinned ?? false,
    folder_id: folderId,
});

const coverPreview = ref<string | null>(share?.coverUrl ?? null);
const over = ref(false);
const heading = computed(() => (share ? '内容を編集' : 'アップロード'));
const backHref = computed(() =>
    share
        ? u(`/shares/${share.id}`)
        : u(folderId ? `/shares/folders/${folderId}` : '/shares'),
);
const fileName = computed(() => form.file?.name ?? share?.fileName ?? null);
const fileBytes = computed(() => form.file?.size ?? share?.fileSize ?? null);
const paste = computed(() => PASTE[form.kind] ?? null);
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

function pickFile(event: Event) {
    form.file = (event.target as HTMLInputElement).files?.[0] ?? null;
    over.value = false;
}

function pickCover(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    revoke();
    form.cover = file;
    coverPreview.value = file
        ? URL.createObjectURL(file)
        : (share?.coverUrl ?? null);
}

function submit() {
    form.post(share ? u(`/shares/${share.id}`) : u('/shares'), {
        forceFormData: true,
    });
}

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

            <section v-if="form.kind !== 'link'" class="c-card p-form__box">
                <label v-if="paste" class="p-form__paste">
                    <span class="p-form__label"
                        >{{ paste.label
                        }}<span
                            v-if="!fileName"
                            class="p-form__req"
                            aria-label="必須"
                            >※</span
                        ></span
                    >
                    <textarea
                        v-model="form.body"
                        rows="7"
                        class="p-form__area"
                        :placeholder="paste.hint"
                    ></textarea>
                    <span v-if="form.errors.body" class="p-form__error">{{
                        form.errors.body
                    }}</span>
                </label>
                <h2 v-else class="p-form__label">
                    ファイル<span
                        v-if="form.kind !== 'other'"
                        class="p-form__req"
                        aria-label="必須"
                        >※</span
                    >
                </h2>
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
                <div v-else-if="paste" class="p-form__or">
                    ファイルでも登録できます
                    <label class="c-btn c-btn--small p-form__pick">
                        ファイルを選ぶ
                        <input
                            type="file"
                            aria-label="ファイル"
                            @change="pickFile"
                        />
                    </label>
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
                    <span class="p-form__hint">{{ FILE_HINT[form.kind] }}</span>
                    <input
                        type="file"
                        aria-label="ファイル"
                        @change="pickFile"
                    />
                </div>
                <span v-if="form.errors.file" class="p-form__error">{{
                    form.errors.file
                }}</span>
                <label v-if="form.kind === 'claude_md'" class="p-form__paste">
                    <span class="p-form__label">または、内容を貼り付ける</span>
                    <textarea
                        v-model="form.body"
                        rows="6"
                        class="p-form__area u-mono"
                        placeholder="# 共通ルール …"
                    ></textarea>
                    <span v-if="form.errors.body" class="p-form__error">{{
                        form.errors.body
                    }}</span>
                </label>
            </section>

            <section class="c-card p-form__rows">
                <div
                    v-if="form.kind === 'link' || form.kind === 'other'"
                    class="p-form__row"
                >
                    <label class="p-form__row-main">
                        <span class="p-form__label"
                            >URL<span
                                v-if="form.kind === 'link'"
                                class="p-form__req"
                                aria-label="必須"
                                >※</span
                            ></span
                        >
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
                                ? '一覧の見本にこの画像が出ます'
                                : '付けない場合は種類の見本になります'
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
                <div class="p-form__row">
                    <div class="p-form__row-main">
                        <span class="p-form__label">固定表示</span>
                        <span class="p-form__row-note"
                            >全員の画面で大きく出ます</span
                        >
                        <button
                            type="button"
                            class="c-switch"
                            role="switch"
                            aria-label="固定表示"
                            :aria-checked="form.pinned"
                            @click="form.pinned = !form.pinned"
                        >
                            <span class="c-switch__track"
                                ><span class="c-switch__knob"></span
                            ></span>
                        </button>
                    </div>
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
                    :pinned="form.pinned"
                    :cover-url="coverPreview"
                    :file-name="fileName"
                    :snippet="
                        form.body.slice(0, 240) ||
                        (paste
                            ? '貼り付けた内容がここに出ます'
                            : 'ファイルの冒頭がここに出ます')
                    "
                    :command="command"
                    :url="form.url"
                />
                <div class="c-share-card__body">
                    <span class="c-share-card__head">
                        <span class="c-kind-icon"
                            ><Icon :name="kindOf(form.kind).icon" :size="12"
                        /></span>
                        <span class="c-share-card__title u-ellipsis">{{
                            form.title || 'タイトル'
                        }}</span>
                    </span>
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
