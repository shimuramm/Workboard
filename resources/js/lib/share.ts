export type Kind = 'work' | 'claude_md' | 'skill' | 'link';

export type ShareCard = {
    id: number;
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
        value: 'claude_md',
        label: 'CLAUDE.md',
        hint: 'Claude への指示書',
        icon: 'doc',
    },
    {
        value: 'skill',
        label: 'スキル',
        hint: '作業手順のまとめ',
        icon: 'command',
    },
    {
        value: 'link',
        label: 'URL・メモ',
        hint: 'リンクや覚え書き',
        icon: 'link',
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
