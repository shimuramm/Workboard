export type Kind =
    | 'work'
    | 'template'
    | 'manual'
    | 'prompt'
    | 'claude_md'
    | 'skill'
    | 'link'
    | 'other';

export type ShareCard = {
    id: number;
    folderId: number | null;
    kind: Kind;
    title: string;
    description: string | null;
    url: string | null;
    by: string;
    date: string;
    fileName: string | null;
    fileSize: number | null;
    coverUrl: string | null;
    snippet: string | null;
    command: string | null;
    favorites: number;
    favorite: boolean;
    pinned: boolean;
};

export type FolderCard = {
    id: number;
    name: string;
    count: number;
    folders: number;
    updated: string;
    thumbs: { kind: Kind; coverUrl: string | null }[];
};

export type FolderRow = {
    id: number;
    name: string;
    depth: number;
    path: string;
};

export type FolderCrumb = { id: number; name: string };

export const KINDS: {
    value: Kind;
    label: string;
    hint: string;
    icon: string;
}[] = [
    {
        value: 'work',
        label: '制作物',
        hint: 'アニメーションや部品',
        icon: 'play',
    },
    {
        value: 'template',
        label: 'テンプレート',
        hint: 'コード・デザイン・動画',
        icon: 'template',
    },
    {
        value: 'manual',
        label: '手順書',
        hint: '繰り返す作業の進め方',
        icon: 'steps',
    },
    {
        value: 'prompt',
        label: 'プロンプト',
        hint: 'うまくいった頼み方',
        icon: 'chat',
    },
    {
        value: 'claude_md',
        label: 'CLAUDE.md',
        hint: 'Claude への指示書',
        icon: 'doc',
    },
    {
        value: 'skill',
        label: 'Skills',
        hint: '作業手順のまとめ',
        icon: 'command',
    },
    {
        value: 'link',
        label: 'URL・メモ',
        hint: 'リンクや覚え書き',
        icon: 'link',
    },
    {
        value: 'other',
        label: 'その他',
        hint: 'どれにも当てはまらないもの',
        icon: 'more',
    },
];

export function kindOf(kind: Kind) {
    return KINDS.find((k) => k.value === kind) ?? KINDS[0];
}

export function host(url: string | null): string {
    if (!url) {
        return '';
    }

    try {
        return new URL(url).host;
    } catch {
        return url;
    }
}
