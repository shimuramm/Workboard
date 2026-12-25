export type ThemeMode = 'light' | 'dark' | 'auto';

export interface Theme {
    mode: ThemeMode;
}

export function applyTheme(mode: ThemeMode): void {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.dataset.theme = mode;
}
