export type ThemeMode = 'light' | 'dark' | 'auto';

export interface Theme {
    mode: ThemeMode;
    accent: string;
    ink: string;
}

export const ACCENT = '#AAC8F0';

export const SWATCHES = [
    { name: '青', color: '#AAC8F0' },
    { name: '紫', color: '#CCBDEA' },
    { name: 'ピンク', color: '#E7B5CB' },
    { name: 'オレンジ', color: '#E8BB9E' },
    { name: '黄', color: '#D2C696' },
    { name: '緑', color: '#A5D3B3' },
] as const;

export function isHex(value: string): boolean {
    return /^#[0-9A-Fa-f]{6}$/.test(value);
}

function luminance(hex: string): number {
    const n = parseInt(hex.slice(1), 16);
    const [r, g, b] = [n >> 16, (n >> 8) & 255, n & 255].map((value) => {
        const v = value / 255;

        return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function ink(hex: string): string {
    const y = luminance(hex);

    return (y + 0.05) / 0.05 >= 1.05 / (y + 0.05) ? '#0A0A0A' : '#FFFFFF';
}

export function applyTheme(mode: ThemeMode, accent: string): void {
    if (typeof document === 'undefined') {
        return;
    }

    const root = document.documentElement;
    const color = isHex(accent) ? accent.toUpperCase() : ACCENT;

    root.dataset.theme = mode;
    root.style.setProperty('--accent', color);
    root.style.setProperty('--accent-text', ink(color));
}
