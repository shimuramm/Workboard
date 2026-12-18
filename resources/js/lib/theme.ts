export type Colors = {
    ground: string;
    card: string;
    text: string;
    sub: string;
    side: string;
    sideText: string;
    sideSub: string;
    sideLine: string;
    accent: string;
    accentText: string;
    navOn: string;
    navOnText: string;
    alertBg: string;
    alertText: string;
    alertNum: string;
    h1: string;
    h1t: string;
    h2: string;
    h2t: string;
    h3: string;
    h3t: string;
    h4: string;
    h4t: string;
    line: string;
    line2: string;
};

type Palette = {
    n: number;
    bg: string;
    fixed?: Colors;
    headline?: string;
    paragraph?: string;
    button?: string;
    buttonText?: string;
    stroke?: string;
    highlight?: string;
    secondary?: string;
    tertiary?: string;
};

export const PALETTES: Palette[] = [
    {
        n: 0,
        bg: '#f6f6f6',
        fixed: {
            ground: '#f6f6f6',
            card: '#ffffff',
            text: '#111111',
            sub: '#666666',
            side: '#ececec',
            sideText: '#111111',
            sideSub: '#666666',
            sideLine: '#d4d4d4',
            accent: '#2563eb',
            accentText: '#ffffff',
            navOn: '#ffffff',
            navOnText: '#111111',
            alertBg: '#fde8e6',
            alertText: '#b42318',
            alertNum: '#d92d20',
            h1: '#ededed',
            h1t: '#111111',
            h2: '#d4d4d4',
            h2t: '#111111',
            h3: '#737373',
            h3t: '#ffffff',
            h4: '#111111',
            h4t: '#ffffff',
            line: '#e5e5e5',
            line2: '#d4d4d4',
        },
    },
    {
        n: 1,
        bg: '#fffffe',
        headline: '#181818',
        paragraph: '#2e2e2e',
        button: '#4fc4cf',
        buttonText: '#181818',
        stroke: '#181818',
        highlight: '#4fc4cf',
        secondary: '#994ff3',
        tertiary: '#fbdd74',
    },
    {
        n: 2,
        bg: '#fffffe',
        headline: '#00214d',
        paragraph: '#1b2d45',
        button: '#00ebc7',
        buttonText: '#00214d',
        stroke: '#00214d',
        highlight: '#00ebc7',
        secondary: '#ff5470',
        tertiary: '#fde24f',
    },
    {
        n: 3,
        bg: '#fffffe',
        headline: '#094067',
        paragraph: '#5f6c7b',
        button: '#3da9fc',
        buttonText: '#fffffe',
        stroke: '#094067',
        highlight: '#3da9fc',
        secondary: '#90b4ce',
        tertiary: '#ef4565',
    },
    {
        n: 4,
        bg: '#16161a',
        headline: '#fffffe',
        paragraph: '#94a1b2',
        button: '#7f5af0',
        buttonText: '#fffffe',
        stroke: '#010101',
        highlight: '#7f5af0',
        secondary: '#72757e',
        tertiary: '#2cb67d',
    },
    {
        n: 5,
        bg: '#f2f7f5',
        headline: '#00473e',
        paragraph: '#475d5b',
        button: '#faae2b',
        buttonText: '#00473e',
        stroke: '#00332c',
        highlight: '#faae2b',
        secondary: '#ffa8ba',
        tertiary: '#fa5246',
    },
    {
        n: 6,
        bg: '#fffffe',
        headline: '#2b2c34',
        paragraph: '#2b2c34',
        button: '#6246ea',
        buttonText: '#fffffe',
        stroke: '#2b2c34',
        highlight: '#6246ea',
        secondary: '#d1d1e9',
        tertiary: '#e45858',
    },
    {
        n: 7,
        bg: '#fec7d7',
        headline: '#0e172c',
        paragraph: '#0e172c',
        button: '#0e172c',
        buttonText: '#fffffe',
        stroke: '#0e172c',
        highlight: '#fec7d7',
        secondary: '#d9d4e7',
        tertiary: '#a786df',
    },
    {
        n: 8,
        bg: '#f8f5f2',
        headline: '#232323',
        paragraph: '#222525',
        button: '#078080',
        buttonText: '#232323',
        stroke: '#232323',
        highlight: '#078080',
        secondary: '#f45d48',
        tertiary: '#f8f5f2',
    },
    {
        n: 9,
        bg: '#eff0f3',
        headline: '#0d0d0d',
        paragraph: '#2a2a2a',
        button: '#ff8e3c',
        buttonText: '#0d0d0d',
        stroke: '#0d0d0d',
        highlight: '#ff8e3c',
        secondary: '#fffffe',
        tertiary: '#d9376e',
    },
    {
        n: 10,
        bg: '#004643',
        headline: '#fffffe',
        paragraph: '#abd1c6',
        button: '#f9bc60',
        buttonText: '#001e1d',
        stroke: '#001e1d',
        highlight: '#f9bc60',
        secondary: '#abd1c6',
        tertiary: '#e16162',
    },
    {
        n: 11,
        bg: '#f9f4ef',
        headline: '#020826',
        paragraph: '#716040',
        button: '#8c7851',
        buttonText: '#fffffe',
        stroke: '#020826',
        highlight: '#8c7851',
        secondary: '#eaddcf',
        tertiary: '#f25042',
    },
    {
        n: 12,
        bg: '#232946',
        headline: '#fffffe',
        paragraph: '#b8c1ec',
        button: '#eebbc3',
        buttonText: '#232946',
        stroke: '#121629',
        highlight: '#eebbc3',
        secondary: '#fffffe',
        tertiary: '#eebbc3',
    },
    {
        n: 13,
        bg: '#0f0e17',
        headline: '#fffffe',
        paragraph: '#a7a9be',
        button: '#ff8906',
        buttonText: '#fffffe',
        stroke: '#000000',
        highlight: '#ff8906',
        secondary: '#f25f4c',
        tertiary: '#e53170',
    },
    {
        n: 14,
        bg: '#fffffe',
        headline: '#272343',
        paragraph: '#2d334a',
        button: '#ffd803',
        buttonText: '#272343',
        stroke: '#272343',
        highlight: '#ffd803',
        secondary: '#e3f6f5',
        tertiary: '#bae8e8',
    },
    {
        n: 15,
        bg: '#faeee7',
        headline: '#33272a',
        paragraph: '#594a4e',
        button: '#ff8ba7',
        buttonText: '#33272a',
        stroke: '#33272a',
        highlight: '#ff8ba7',
        secondary: '#ffc6c7',
        tertiary: '#c3f0ca',
    },
    {
        n: 16,
        bg: '#55423d',
        headline: '#fffffe',
        paragraph: '#fff3ec',
        button: '#ffc0ad',
        buttonText: '#271c19',
        stroke: '#140d0b',
        highlight: '#e78fb3',
        secondary: '#ffc0ad',
        tertiary: '#9656a1',
    },
    {
        n: 17,
        bg: '#fef6e4',
        headline: '#001858',
        paragraph: '#172c66',
        button: '#f582ae',
        buttonText: '#001858',
        stroke: '#001858',
        highlight: '#fef6e4',
        secondary: '#8bd3dd',
        tertiary: '#f582ae',
    },
];

export const DEFAULT_THEME = '6';

function hex(h: string): number[] {
    const s = h.replace('#', '');

    return [0, 2, 4].map((i) => parseInt(s.slice(i, i + 2), 16));
}

function toHex(a: number[]): string {
    return (
        '#' + a.map((v) => Math.round(v).toString(16).padStart(2, '0')).join('')
    );
}

function mix(a: string, b: string, t: number): string {
    const x = hex(a);
    const y = hex(b);

    return toHex(x.map((v, i) => v + (y[i] - v) * t));
}

function lum(h: string): number {
    const c = hex(h).map((v) => {
        const n = v / 255;

        return n <= 0.03928 ? n / 12.92 : Math.pow((n + 0.055) / 1.055, 2.4);
    });

    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
}

function cr(a: string, b: string): number {
    const x = lum(a);
    const y = lum(b);

    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
}

function best(bg: string, list: string[]): string {
    return list.slice().sort((p, q) => cr(bg, q) - cr(bg, p))[0];
}

function redness(h: string): number {
    const c = hex(h).map((v) => v / 255);
    const mx = Math.max(c[0], c[1], c[2]);
    const mn = Math.min(c[0], c[1], c[2]);
    const d = mx - mn;

    if (d < 0.25) {
        return 999;
    }

    let hue =
        mx === c[0]
            ? ((c[1] - c[2]) / d) % 6
            : mx === c[1]
              ? (c[2] - c[0]) / d + 2
              : (c[0] - c[1]) / d + 4;
    hue = (hue * 60 + 360) % 360;

    return Math.min(hue, 360 - hue);
}

export function derive(p: Palette): Colors {
    if (p.fixed) {
        return { ...p.fixed };
    }

    const headline = p.headline as string;
    const paragraph = p.paragraph as string;
    const button = p.button as string;
    const dark = lum(p.bg) < 0.2;
    const text = headline;
    const ground = dark
        ? p.bg
        : cr(p.bg, '#fffffe') < 1.03
          ? mix(p.bg, text, 0.04)
          : p.bg;
    const card = dark ? mix(p.bg, text, 0.07) : '#fffffe';
    let sub = paragraph;

    for (let i = 0; i < 6 && cr(sub, card) < 4.5; i++) {
        sub = mix(sub, text, 0.25);
    }

    const side = dark ? mix(p.bg, '#000000', 0.4) : text;
    const sideText = mix(side, '#ffffff', 0.92);
    const sideSub = mix(side, '#ffffff', 0.7);
    const sideLine = mix(side, '#ffffff', 0.16);
    const cands = [
        button,
        p.highlight as string,
        p.tertiary as string,
        p.secondary as string,
    ];
    const accent =
        cands.find((c) => cr(c, card) >= 1.25 && cr(c, text) >= 1.15) || button;
    let accentText = accent === button ? (p.buttonText as string) : text;

    if (cr(accent, accentText) < 3) {
        accentText = best(accent, [text, card, '#fffffe', p.stroke as string]);
    }

    const reds = cands
        .filter((c) => c !== accent && redness(c) <= 32)
        .sort((a, b) => redness(a) - redness(b));
    const alertBg = reds[0] || (dark ? '#ff7a70' : '#d9381e');
    const alertText = best(alertBg, [text, card, '#fffffe', '#000000']);
    let alertNum = alertBg;

    for (let i = 0; i < 8 && cr(alertNum, card) < 3; i++) {
        alertNum = mix(alertNum, dark ? '#ffffff' : '#000000', 0.15);
    }

    const h1 = mix(card, text, 0.1);
    const h2 = mix(card, text, 0.26);
    const h3 = mix(card, text, 0.62);
    const h4 = text;
    const navOn = cr(accent, side) >= 2 ? accent : sideText;
    const navOnText = navOn === accent ? accentText : side;

    return {
        ground,
        card,
        text,
        sub,
        side,
        sideText,
        sideSub,
        sideLine,
        accent,
        accentText,
        navOn,
        navOnText,
        alertBg,
        alertText,
        alertNum,
        h1,
        h1t: best(h1, [text, card]),
        h2,
        h2t: best(h2, [text, card]),
        h3,
        h3t: best(h3, [text, card]),
        h4,
        h4t: card,
        line: mix(ground, text, 0.13),
        line2: mix(card, text, 0.24),
    };
}

export function palette(theme: string | number | null | undefined): Palette {
    return (
        PALETTES.find((p) => String(p.n) === String(theme ?? DEFAULT_THEME)) ??
        PALETTES[6]
    );
}

export function cssVars(colors: Colors): Record<string, string> {
    const vars: Record<string, string> = {};

    for (const [key, value] of Object.entries(colors)) {
        vars[
            '--' +
                key
                    .replace(/[A-Z]/g, (m) => '-' + m.toLowerCase())
                    .replace(/(\d)t$/, '$1-t')
        ] = value;
    }

    return vars;
}

export function themeLabel(n: number): string {
    return n === 0 ? 'シンプル' : `テーマ ${n}`;
}
