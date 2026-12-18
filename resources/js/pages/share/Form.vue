<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import ShareThumb from '@/components/ShareThumb.vue';
import { fileSize } from '@/lib/format';
import { KINDS } from '@/lib/share';
import type { Kind } from '@/lib/share';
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

const { share, maxMb } = defineProps<{
    share: Editing | null;
    maxMb: number;
}>();

const FILE_HINT: Record<Kind, string> = {
    work: `HTML・画像・動画・ZIP など。1ファイル ${maxMb}MB まで`,
    claude_md: 'CLAUDE.md などの Markdown ファイル',
    skill: 'スキルのフォルダを ZIP にしたもの、または SKILL.md',
    link: '',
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
}>({
    kind: share?.kind ?? 'work',
    title: share?.title ?? '',
    description: share?.description ?? '',
    url: share?.url ?? '',
    body: share?.body ?? '',
    file: null,
    cover: null,
    pinned: share?.pinned ?? false,
});

const coverPreview = ref<string | null>(share?.coverUrl ?? null);
const over = ref(false);
const heading = computed(() => (share ? '内容を編集' : 'アップロード'));
const backHref = computed(() =>
    share ? u(`/shares/${share.id}`) : u('/shares'),
);
const fileName = computed(() => form.file?.name ?? share?.fileName ?? null);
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
    <Head :title="heading" />

    <div>
        <Link :href="backHref" class="c-text-btn"
            ><Icon name="back" />{{
                share ? '共有物に戻る' : '共有広場に戻る'
            }}</Link
        >
    </div>
    <h1 class="c-head__title">{{ heading }}</h1>

    <form class="p-form__cols" @submit.prevent="submit">
        <section class="c-card p-form__panel">
            <div class="p-form__field">
                種類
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
                        <span
                            class="c-kind p-show__kind"
                            :class="`is-${kind.value}`"
                            ><Icon :name="kind.icon" :size="14" />{{
                                kind.label
                            }}</span
                        >
                        <span class="p-form__hint">{{ kind.hint }}</span>
                    </button>
                </div>
                <span v-if="form.errors.kind" class="p-form__error">{{
                    form.errors.kind
                }}</span>
            </div>

            <div v-if="form.kind !== 'link'" class="p-form__field">
                ファイル
                <div
                    class="p-form__drop"
                    :class="{ 'is-over': over }"
                    @dragenter="over = true"
                    @dragleave="over = false"
                >
                    <Icon name="upload" />
                    <strong>ファイルをここに置く、または選ぶ</strong>
                    <span class="p-form__hint">{{ FILE_HINT[form.kind] }}</span>
                    <input
                        type="file"
                        aria-label="ファイル"
                        @change="pickFile"
                    />
                </div>
                <div v-if="fileName" class="p-form__file">
                    <span class="u-mono">{{ fileName }}</span>
                    <small>{{ fileSize(fileBytes) }}</small>
                    <button
                        v-if="form.file"
                        type="button"
                        @click="form.file = null"
                    >
                        外す
                    </button>
                </div>
                <span v-if="form.errors.file" class="p-form__error">{{
                    form.errors.file
                }}</span>
            </div>

            <label v-if="form.kind === 'claude_md'" class="p-form__field">
                または、内容を貼り付ける
                <textarea
                    v-model="form.body"
                    rows="6"
                    class="p-form__input u-mono"
                    placeholder="# 共通ルール …"
                ></textarea>
                <span v-if="form.errors.body" class="p-form__error">{{
                    form.errors.body
                }}</span>
            </label>

            <label v-if="form.kind === 'link'" class="p-form__field">
                URL
                <input
                    v-model="form.url"
                    type="url"
                    class="p-form__input"
                    placeholder="https://"
                />
                <span v-if="form.errors.url" class="p-form__error">{{
                    form.errors.url
                }}</span>
            </label>

            <label class="p-form__field">
                タイトル
                <input
                    v-model="form.title"
                    type="text"
                    class="p-form__input"
                    maxlength="100"
                    required
                />
                <span v-if="form.errors.title" class="p-form__error">{{
                    form.errors.title
                }}</span>
            </label>

            <label class="p-form__field">
                説明
                <span class="p-form__hint">一覧のカードに1行で出ます</span>
                <textarea
                    v-model="form.description"
                    rows="2"
                    class="p-form__input"
                    maxlength="200"
                ></textarea>
                <span v-if="form.errors.description" class="p-form__error">{{
                    form.errors.description
                }}</span>
            </label>

            <div v-if="form.kind === 'work'" class="p-form__field">
                見出し画像（一覧に出る絵）
                <div class="p-form__cover">
                    <div class="p-form__drop p-form__cover-drop">
                        <img v-if="coverPreview" :src="coverPreview" alt="" />
                        <template v-else
                            ><Icon name="upload" />画像を選ぶ</template
                        >
                        <input
                            type="file"
                            accept="image/*"
                            aria-label="見出し画像"
                            @change="pickCover"
                        />
                    </div>
                    <div class="p-form__cover-note">
                        横長の画像を1枚（スクリーンショットで十分です）。付けない場合は、種類の色とアイコンだけのカードになります。
                    </div>
                </div>
                <span v-if="form.errors.cover" class="p-form__error">{{
                    form.errors.cover
                }}</span>
            </div>

            <label class="p-form__check">
                <input
                    v-model="form.pinned"
                    type="checkbox"
                />固定表示にする（全員の画面の先頭に出ます）
            </label>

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
        </section>

        <div class="p-form__side">
            <h2 class="p-share__h2">一覧での見え方</h2>
            <div class="c-card c-share-card">
                <ShareThumb
                    :kind="form.kind"
                    :pinned="form.pinned"
                    :cover-url="coverPreview"
                    :file-name="fileName"
                    :snippet="
                        form.body.slice(0, 240) ||
                        'ファイルの冒頭がここに出ます'
                    "
                    :command="command"
                    :url="form.url"
                />
                <div class="c-share-card__body">
                    <span class="c-share-card__title">{{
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
        </div>
    </form>
</template>
