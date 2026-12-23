export function monthDay(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return `${date.getMonth() + 1}月${date.getDate()}日`;
}

export function monthDayTime(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${monthDay(value)} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export function dateTime(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${date.getFullYear()}/${pad(date.getMonth() + 1)}/${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export function shortDate(value: string): string {
    const [, month, day] = value.split('-');

    return `${Number(month)}/${Number(day)}`;
}

export function fileSize(bytes: number | null): string {
    if (bytes === null) {
        return '';
    }

    if (bytes < 1024) {
        return `${bytes}B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)}KB`;
    }

    return `${(bytes / 1024 / 1024).toFixed(1)}MB`;
}
