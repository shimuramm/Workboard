import hljs from 'highlight.js/lib/common';
import { config } from 'md-editor-v3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { Ref } from 'vue';

export const MARKDOWN_LANGUAGE = 'ja-JP';

config({
    editorExtensions: {
        highlight: { instance: hljs },
        screenfull: { instance: { isEnabled: false } },
    },
    editorConfig: {
        languageUserDefined: {
            [MARKDOWN_LANGUAGE]: {
                toolbarTips: {
                    bold: '太字',
                    underline: '下線',
                    italic: '斜体',
                    strikeThrough: '取り消し線',
                    title: '見出し',
                    sub: '下付き',
                    sup: '上付き',
                    quote: '引用',
                    unorderedList: '箇条書き',
                    orderedList: '番号付きリスト',
                    task: 'チェックリスト',
                    codeRow: 'コード（行内）',
                    code: 'コード（ブロック）',
                    link: 'リンク',
                    image: '画像',
                    table: '表',
                    revoke: '元に戻す',
                    next: 'やり直す',
                    preview: '見え方を並べる',
                    previewOnly: '見え方だけにする',
                    htmlPreview: 'HTML を見る',
                    catalog: '目次',
                },
                titleItem: {
                    h1: '見出し 1',
                    h2: '見出し 2',
                    h3: '見出し 3',
                    h4: '見出し 4',
                    h5: '見出し 5',
                    h6: '見出し 6',
                },
                linkModalTips: {
                    linkTitle: 'リンクを入れる',
                    imageTitle: '画像を入れる',
                    descLabel: '表示する文字',
                    descLabelPlaceHolder: '表示する文字',
                    urlLabel: 'URL',
                    urlLabelPlaceHolder: 'https://',
                    buttonOK: '入れる',
                },
                copyCode: {
                    text: 'コピー',
                    successTips: 'コピーしました',
                    failTips: 'コピーできませんでした',
                },
                footer: {
                    markdownTotal: '文字数',
                    scrollAuto: 'スクロールを合わせる',
                },
            },
        },
    },
    markdownItConfig(md) {
        md.set({ breaks: true, linkify: true });

        const open =
            md.renderer.rules.link_open ??
            ((tokens, idx, options, _env, self) =>
                self.renderToken(tokens, idx, options));

        md.renderer.rules.link_open = (tokens, idx, options, env, self) => {
            tokens[idx].attrSet('target', '_blank');
            tokens[idx].attrSet('rel', 'noopener noreferrer');

            return open(tokens, idx, options, env, self);
        };
    },
});

export function useDark(): Ref<boolean> {
    const dark = ref(false);
    let media: MediaQueryList | null = null;

    function read() {
        const mode = document.documentElement.dataset.theme;

        dark.value = mode === 'dark' || (mode !== 'light' && !!media?.matches);
    }

    onMounted(() => {
        media = window.matchMedia('(prefers-color-scheme: dark)');
        media.addEventListener('change', read);
        read();
    });

    onBeforeUnmount(() => media?.removeEventListener('change', read));

    return dark;
}
