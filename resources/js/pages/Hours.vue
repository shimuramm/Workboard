<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHead from '@/components/PageHead.vue';
import SlideGroup from '@/components/SlideGroup.vue';
import { shortDate } from '@/lib/format';
import { u } from '@/lib/url';

type Issue = {
    key: string;
    summary: string;
    projectKey: string;
    type: string;
    assignee: string | null;
    assigneeId: number | null;
    hours: number | null;
    date: string;
};

type Person = { id: string; name: string; hours: number };

type Row = {
    id: string;
    name: string;
    hours: number;
    count: number;
    before: number;
    blank: number;
    people: Person[];
    types: string[];
};

type Tab = 'type' | 'member' | 'issue';

const { ready, hours } = defineProps<{
    ready: boolean;
    hours: {
        fetchedAt: string;
        domain: string;
        since: string;
        projects: string[];
        projectNames?: Record<string, string>;
        members: { id: number; name: string }[];
        issues: Issue[];
    } | null;
}>();

const NONE = 'none';
const ALL = 'all';
const CHART_HEIGHT = 168;
const PAGE = 30;
const SPANS = [
    { value: 1, label: '月' },
    { value: 6, label: '半年' },
    { value: 12, label: '年' },
];
const TABS: { value: Tab; label: string }[] = [
    { value: 'type', label: '種別' },
    { value: 'member', label: '担当者' },
    { value: 'issue', label: '実績未入力' },
];

const loading = ref(false);
const project = ref(ALL);
const span = ref(1);
const tab = ref<Tab>('type');
const query = ref('');
const opened = ref<Record<string, boolean>>({});
const full = ref<Record<string, boolean>>({});
const broken = ref<Record<string, boolean>>({});
const drafts = ref<Record<string, string>>({});
const sending = ref<Record<string, boolean>>({});
const failed = ref<Record<string, string>>({});

const months = computed(() => {
    if (!hours) {
        return [];
    }

    const list: string[] = [];
    const last = new Date(hours.fetchedAt);
    let year = Number(hours.since.slice(0, 4));
    let month = Number(hours.since.slice(5, 7));

    while (
        year < last.getFullYear() ||
        (year === last.getFullYear() && month <= last.getMonth() + 1)
    ) {
        list.push(`${year}-${String(month).padStart(2, '0')}`);
        month += 1;

        if (month > 12) {
            month = 1;
            year += 1;
        }
    }

    return list;
});

const end = ref(Math.max(0, months.value.length - 1));

watch(
    () => months.value.length,
    (length) => (end.value = Math.max(0, length - 1)),
);

const syncText = computed(() => {
    if (!ready) {
        return 'Backlog がまだつながっていません';
    }

    if (!hours) {
        return 'まだ更新していません';
    }

    const at = new Date(hours.fetchedAt);
    const now = new Date();
    const pad = (value: number) => String(value).padStart(2, '0');
    const time = `${pad(at.getHours())}:${pad(at.getMinutes())}`;

    return at.toDateString() === now.toDateString()
        ? `sync ${time}`
        : `sync ${pad(at.getMonth() + 1)}/${pad(at.getDate())} ${time}`;
});

const scoped = computed(() =>
    (hours?.issues ?? []).filter(
        (issue) => project.value === ALL || issue.projectKey === project.value,
    ),
);

const worked = computed(() =>
    scoped.value.filter((issue) => (issue.hours ?? 0) > 0),
);

const picked = computed(() =>
    months.value.slice(Math.max(0, end.value - span.value + 1), end.value + 1),
);

const earlier = computed(() => {
    const from = end.value - span.value * 2 + 1;

    return from < 0 ? [] : months.value.slice(from, end.value - span.value + 1);
});

const current = computed(() => within(worked.value, picked.value));
const previous = computed(() => within(worked.value, earlier.value));

const total = computed(() => sum(current.value));

const change = computed(() => {
    if (earlier.value.length === 0) {
        return '';
    }

    const value = Math.round((total.value - sum(previous.value)) * 10) / 10;

    return `${span.value === 1 ? '先月' : '前の期間'}より ${value > 0 ? '+' : value < 0 ? '−' : '±'}${Math.abs(value)} h`;
});

const rate = computed(() => {
    const all = current.value.length + blank.value.length;

    return all > 0 ? Math.round((current.value.length / all) * 100) : null;
});

const blank = computed(() =>
    within(
        scoped.value.filter((issue) => issue.hours === null),
        picked.value,
    ),
);

const bars = computed(() => {
    const totals: Record<string, number> = {};

    for (const issue of worked.value) {
        const month = issue.date.slice(0, 7);

        totals[month] = (totals[month] ?? 0) + (issue.hours ?? 0);
    }

    const max = Math.max(1, ...months.value.map((month) => totals[month] ?? 0));

    return months.value.map((month, index) => ({
        month,
        index,
        label: `${Number(month.slice(5))}月`,
        hours: totals[month] ?? 0,
        height: Math.round(((totals[month] ?? 0) / max) * CHART_HEIGHT),
        on: picked.value.includes(month),
    }));
});

const periodLabel = computed(() => {
    const first = picked.value[0];
    const last = picked.value[picked.value.length - 1];

    if (!first || !last) {
        return '';
    }

    const name = (month: string, year: boolean) =>
        `${year ? `${month.slice(0, 4)}年` : ''}${Number(month.slice(5))}月`;

    return first === last
        ? name(last, true)
        : `${name(first, true)}〜${name(last, first.slice(0, 4) !== last.slice(0, 4))}`;
});

const diffLabel = computed(() =>
    span.value === 1 ? '先月との差' : '前の期間との差',
);

const typeRows = computed(() =>
    rows(
        (issue) => issue.type || NONE,
        (issue) => issue.type || '種別なし',
    ).filter((row) => row.count > 0),
);

const memberRows = computed(() => {
    const list = rows(
        (issue) => memberId(issue),
        (issue) => issue.assignee ?? '担当者なし',
    );
    const listed = new Set(list.map((row) => row.id));

    return [
        ...list,
        ...(hours?.members ?? [])
            .filter((member) => !listed.has(String(member.id)))
            .sort((a, b) => a.name.localeCompare(b.name, 'ja'))
            .map((member): Row => ({
                id: String(member.id),
                name: member.name,
                hours: 0,
                count: 0,
                before: 0,
                blank: 0,
                people: [],
                types: [],
            })),
    ];
});

const word = computed(() => query.value.trim().toLowerCase());

const typeList = computed(() =>
    typeRows.value.filter((row) => row.name.toLowerCase().includes(word.value)),
);

const memberList = computed(() =>
    memberRows.value.filter((row) =>
        row.name.toLowerCase().includes(word.value),
    ),
);

type Group = { id: string; name: string; issues: Issue[] };

const groups = computed(() => {
    const map = new Map<string, Group>();

    for (const issue of blank.value) {
        if (
            !`${issue.key} ${issue.summary} ${issue.type} ${issue.assignee ?? ''}`
                .toLowerCase()
                .includes(word.value)
        ) {
            continue;
        }

        const id = memberId(issue);
        const group = map.get(id) ?? {
            id,
            name: issue.assignee ?? '担当者なし',
            issues: [],
        };

        group.issues.push(issue);
        map.set(id, group);
    }

    return [...map.values()]
        .map((group) => ({
            ...group,
            issues: group.issues.sort((a, b) => b.date.localeCompare(a.date)),
        }))
        .sort(
            (a, b) =>
                b.issues.length - a.issues.length ||
                a.name.localeCompare(b.name, 'ja'),
        );
});

const placeholder = computed(
    () =>
        ({
            type: '種別を探す',
            member: '担当者を探す',
            issue: '課題・種別・担当者で探す',
        })[tab.value],
);

function within(list: Issue[], range: string[]): Issue[] {
    return list.filter((issue) => range.includes(issue.date.slice(0, 7)));
}

function sum(list: Issue[]): number {
    return list.reduce((value, issue) => value + (issue.hours ?? 0), 0);
}

function memberId(issue: Issue): string {
    return issue.assigneeId === null ? NONE : String(issue.assigneeId);
}

function rows(id: (issue: Issue) => string, name: (issue: Issue) => string) {
    const map = new Map<
        string,
        Row & {
            byPerson: Map<string, Person>;
            byType: Map<string, number>;
        }
    >();
    const row = (issue: Issue) => {
        const key = id(issue);
        let item = map.get(key);

        if (!item) {
            item = {
                id: key,
                name: name(issue),
                hours: 0,
                count: 0,
                before: 0,
                blank: 0,
                people: [],
                types: [],
                byPerson: new Map(),
                byType: new Map(),
            };
            map.set(key, item);
        }

        return item;
    };

    for (const issue of current.value) {
        const item = row(issue);
        const value = issue.hours ?? 0;
        const person = item.byPerson.get(memberId(issue)) ?? {
            id: memberId(issue),
            name: issue.assignee ?? '担当者なし',
            hours: 0,
        };

        person.hours += value;
        item.byPerson.set(person.id, person);
        item.byType.set(
            issue.type || '種別なし',
            (item.byType.get(issue.type || '種別なし') ?? 0) + value,
        );
        item.hours += value;
        item.count += 1;
    }

    for (const issue of blank.value) {
        row(issue).blank += 1;
    }

    for (const issue of previous.value) {
        const item = map.get(id(issue));

        if (item) {
            item.before += issue.hours ?? 0;
        }
    }

    return [...map.values()]
        .map((item): Row => ({
            id: item.id,
            name: item.name,
            hours: item.hours,
            count: item.count,
            before: item.before,
            blank: item.blank,
            people: [...item.byPerson.values()].sort(
                (a, b) =>
                    b.hours - a.hours || a.name.localeCompare(b.name, 'ja'),
            ),
            types: [...item.byType.entries()]
                .sort((a, b) => b[1] - a[1])
                .slice(0, 1)
                .map(([type]) => type),
        }))
        .sort((a, b) => b.hours - a.hours || b.blank - a.blank);
}

function num(value: number): string {
    return String(Math.round(value * 10) / 10);
}

function share(value: number): string {
    return total.value > 0
        ? `${Math.round((value / total.value) * 100)}%`
        : '–';
}

function diff(row: Row): string {
    if (earlier.value.length === 0) {
        return '–';
    }

    const value = Math.round((row.hours - row.before) * 10) / 10;

    return `${value > 0 ? '+' : value < 0 ? '−' : '±'}${Math.abs(value)} h`;
}

function width(value: number, list: Row[]): string {
    const max = list[0]?.hours ?? 0;

    return `${max > 0 ? Math.round((value / max) * 100) : 0}%`;
}

function step(by: number) {
    end.value = Math.min(
        months.value.length - 1,
        Math.max(span.value - 1, end.value + by),
    );
}

function pickSpan(value: number) {
    span.value = value;
    end.value = Math.max(end.value, Math.min(value, months.value.length) - 1);
}

function isOpen(id: string): boolean {
    return word.value !== '' || (opened.value[id] ?? false);
}

function toggle(id: string) {
    opened.value[id] = !isOpen(id);
}

function valid(key: string): boolean {
    const text = (drafts.value[key] ?? '').trim();
    const value = Number(text);

    return /^\d+(\.\d{1,2})?$/.test(text) && value > 0 && value <= 999;
}

function enter(key: string) {
    if (!valid(key) || sending.value[key]) {
        return;
    }

    router.put(
        u(`/hours/issues/${key}`),
        { hours: drafts.value[key].trim() },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                sending.value[key] = true;
                delete failed.value[key];
            },
            onSuccess: () => delete drafts.value[key],
            onError: (errors) =>
                (failed.value[key] = errors.hours ?? '登録できませんでした'),
            onFinish: () => delete sending.value[key],
        },
    );
}

function refresh() {
    router.post(
        u('/hours/refresh'),
        {},
        {
            preserveScroll: true,
            onStart: () => (loading.value = true),
            onFinish: () => (loading.value = false),
        },
    );
}
</script>

<template>
    <PageHead title="制作部工数管理">
        <p class="c-head__sync" :class="{ 'is-ok': ready && hours }">
            {{ syncText }}
        </p>
        <button
            type="button"
            class="c-head__round"
            :class="{ 'is-busy': loading }"
            :disabled="loading || !ready"
            :aria-label="loading ? '読み込み中' : '最新にする'"
            :title="loading ? '読み込み中…' : '最新にする'"
            @click="refresh"
        >
            <Icon name="refresh" :size="17" />
        </button>
    </PageHead>

    <section v-if="!ready" class="c-card p-board__empty">
        <div>Backlog と連携すると、ここに実績時間の集計が表示されます。</div>
        <Link :href="u('/settings#connect')" class="c-btn c-btn--primary"
            >連携設定を開く</Link
        >
    </section>

    <section v-else-if="!hours" class="c-card p-board__empty">
        <div>
            まだ Backlog
            から実績時間を読み込んでいません。最初の読み込みには少し時間がかかります。
        </div>
        <button
            type="button"
            class="c-btn c-btn--primary"
            :disabled="loading"
            @click="refresh"
        >
            <Icon name="refresh" />{{
                loading ? '読み込み中…' : 'Backlog から読み込む'
            }}
        </button>
    </section>

    <section
        v-else-if="hours.members.length === 0"
        class="c-card p-board__empty"
    >
        <div>
            制作の人がまだ決まっていません。対応状況の部署の振り分けで「制作」にした人の実績時間を、ここで集計します。
        </div>
        <Link :href="u('/board')" class="c-btn c-btn--primary"
            >対応状況を開く</Link
        >
    </section>

    <template v-else>
        <div class="p-hours__tools">
            <SlideGroup class="c-seg" role="group" aria-label="プロジェクト">
                <button
                    v-for="item in [ALL, ...hours.projects]"
                    :key="item"
                    type="button"
                    class="c-seg__item"
                    :class="{ 'is-on': project === item }"
                    :aria-pressed="project === item"
                    @click="project = item"
                >
                    {{
                        item === ALL
                            ? 'すべて'
                            : (hours.projectNames?.[item] ?? item)
                    }}
                </button>
            </SlideGroup>
            <SlideGroup
                class="c-seg p-hours__span"
                role="group"
                aria-label="期間の長さ"
            >
                <button
                    v-for="item in SPANS"
                    :key="item.value"
                    type="button"
                    class="c-seg__item"
                    :class="{ 'is-on': span === item.value }"
                    :aria-pressed="span === item.value"
                    @click="pickSpan(item.value)"
                >
                    {{ item.label }}
                </button>
            </SlideGroup>
            <div class="p-hours__period">
                <button
                    type="button"
                    class="p-hours__step p-hours__step--back"
                    aria-label="前の月へ"
                    :disabled="end <= span - 1"
                    @click="step(-1)"
                >
                    <Icon name="right" :size="14" />
                </button>
                <span class="p-hours__period-name u-num">{{
                    periodLabel
                }}</span>
                <button
                    type="button"
                    class="p-hours__step"
                    aria-label="次の月へ"
                    :disabled="end >= months.length - 1"
                    @click="step(1)"
                >
                    <Icon name="right" :size="14" />
                </button>
            </div>
        </div>

        <div class="p-hours__top">
            <section
                class="c-card p-hours__card p-hours__chart"
                aria-label="月ごとの合計"
            >
                <div class="p-hours__bars">
                    <button
                        v-for="bar in bars"
                        :key="bar.month"
                        type="button"
                        class="p-hours__bar"
                        :class="{ 'is-on': bar.on }"
                        :aria-pressed="bar.on"
                        :aria-label="`${bar.label} ${num(bar.hours)} h`"
                        @click="end = Math.max(span - 1, bar.index)"
                    >
                        <span class="p-hours__bar-value u-num">{{
                            num(bar.hours)
                        }}</span>
                        <span
                            class="p-hours__bar-fill"
                            :style="{ height: `${bar.height}px` }"
                        ></span>
                        <span class="p-hours__bar-name u-num">{{
                            bar.label
                        }}</span>
                    </button>
                </div>
            </section>

            <section class="c-card p-hours__card p-hours__summary">
                <h2 class="p-hours__summary-label">{{ periodLabel }}の合計</h2>
                <p class="p-hours__summary-total">
                    <b class="u-num">{{ num(total) }}</b>h
                </p>
                <p class="p-hours__summary-change">{{ change }}</p>
                <dl class="p-hours__summary-list">
                    <div>
                        <dt>実績のある課題</dt>
                        <dd class="u-num">{{ current.length }} 件</dd>
                    </div>
                    <div>
                        <dt>実績未入力の完了課題</dt>
                        <dd
                            class="u-num"
                            :class="{ 'is-alert': blank.length > 0 }"
                        >
                            {{ blank.length }} 件
                        </dd>
                    </div>
                    <div>
                        <dt>入力率</dt>
                        <dd class="u-num">
                            {{ rate === null ? '–' : `${rate}%` }}
                        </dd>
                    </div>
                </dl>
                <span class="p-hours__track p-hours__summary-rate"
                    ><span :style="{ width: `${rate ?? 0}%` }"></span
                ></span>
            </section>
        </div>

        <section class="c-card p-hours__card">
            <div class="p-hours__head">
                <SlideGroup
                    class="c-seg"
                    role="group"
                    aria-label="表の切り替え"
                >
                    <button
                        v-for="item in TABS"
                        :key="item.value"
                        type="button"
                        class="c-seg__item"
                        :class="{ 'is-on': tab === item.value }"
                        :aria-pressed="tab === item.value"
                        @click="tab = item.value"
                    >
                        {{ item.label
                        }}<span
                            v-if="item.value === 'issue' && blank.length > 0"
                            class="c-seg__count u-num"
                            >{{ blank.length }}</span
                        >
                    </button>
                </SlideGroup>
                <label class="c-search p-hours__search">
                    <Icon name="search" :size="16" />
                    <input
                        v-model="query"
                        type="search"
                        :aria-label="placeholder"
                        :placeholder="placeholder"
                    />
                </label>
            </div>

            <table v-if="tab !== 'issue'" class="p-hours__table">
                <thead>
                    <tr>
                        <th>{{ tab === 'type' ? '種別' : '担当者' }}</th>
                        <th></th>
                        <th class="is-num">時間</th>
                        <th class="is-num">課題</th>
                        <th class="is-num">全体比</th>
                        <th class="is-num">{{ diffLabel }}</th>
                        <th>{{ tab === 'type' ? '担当者' : '多い種別' }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in tab === 'type' ? typeList : memberList"
                        :key="row.id"
                    >
                        <td class="p-hours__name">
                            <span class="u-ellipsis">{{ row.name }}</span>
                        </td>
                        <td class="p-hours__cell-bar">
                            <span class="p-hours__track"
                                ><span
                                    :style="{
                                        width: width(
                                            row.hours,
                                            tab === 'type'
                                                ? typeRows
                                                : memberRows,
                                        ),
                                    }"
                                ></span
                            ></span>
                        </td>
                        <td class="is-num p-hours__value u-num">
                            {{ num(row.hours) }} h
                        </td>
                        <td class="is-num is-sub u-num">{{ row.count }}件</td>
                        <td class="is-num is-sub u-num">
                            {{ share(row.hours) }}
                        </td>
                        <td class="is-num is-sub u-num">{{ diff(row) }}</td>
                        <td v-if="tab === 'type'" class="p-hours__faces">
                            <template
                                v-for="person in row.people"
                                :key="person.id"
                            >
                                <img
                                    v-if="
                                        person.id !== NONE && !broken[person.id]
                                    "
                                    :src="u(`/board/icon/${person.id}`)"
                                    width="24"
                                    height="24"
                                    :alt="person.name"
                                    :title="`${person.name} ${num(person.hours)} h`"
                                    loading="lazy"
                                    class="c-avatar c-avatar--image p-hours__face"
                                    @error="broken[person.id] = true"
                                />
                                <span
                                    v-else
                                    class="c-avatar p-hours__face"
                                    :title="`${person.name} ${num(person.hours)} h`"
                                    >{{ person.name.slice(0, 1) }}</span
                                >
                            </template>
                        </td>
                        <td v-else class="is-sub p-hours__types">
                            <span class="u-ellipsis">{{
                                row.types.join('・')
                            }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div v-else class="p-hours__groups">
                <section
                    v-for="group in groups"
                    :key="group.id"
                    class="p-hours__group"
                >
                    <button
                        type="button"
                        class="p-hours__group-head"
                        :aria-expanded="isOpen(group.id)"
                        @click="toggle(group.id)"
                    >
                        <img
                            v-if="group.id !== NONE && !broken[group.id]"
                            :src="u(`/board/icon/${group.id}`)"
                            width="24"
                            height="24"
                            alt=""
                            loading="lazy"
                            class="c-avatar c-avatar--image p-hours__group-face"
                            @error="broken[group.id] = true"
                        />
                        <span v-else class="c-avatar p-hours__group-face">{{
                            group.name.slice(0, 1)
                        }}</span>
                        <b class="p-hours__group-name">{{ group.name }}</b>
                        <span class="p-hours__group-count u-num"
                            >未入力 {{ group.issues.length }} 件</span
                        >
                        <Icon
                            name="right"
                            :size="16"
                            class="p-hours__group-arrow"
                        />
                    </button>
                    <div
                        class="p-hours__fold"
                        :class="{ 'is-open': isOpen(group.id) }"
                        :inert="!isOpen(group.id)"
                    >
                        <div class="p-hours__body">
                            <ul class="p-hours__issues">
                                <li
                                    v-for="issue in group.issues.slice(
                                        0,
                                        full[group.id] ? undefined : PAGE,
                                    )"
                                    :key="issue.key"
                                    class="p-hours__issue"
                                >
                                    <a
                                        :href="`https://${hours.domain}/view/${issue.key}`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="p-hours__key u-num"
                                        >{{ issue.key }}</a
                                    >
                                    <span class="p-hours__summary u-ellipsis">{{
                                        issue.summary
                                    }}</span>
                                    <span class="p-hours__type u-ellipsis">{{
                                        issue.type
                                    }}</span>
                                    <span class="p-hours__date u-num">{{
                                        shortDate(issue.date)
                                    }}</span>
                                    <form
                                        class="p-hours__form"
                                        @submit.prevent="enter(issue.key)"
                                    >
                                        <input
                                            v-model="drafts[issue.key]"
                                            type="text"
                                            inputmode="decimal"
                                            class="p-hours__input u-num"
                                            :class="{
                                                'is-error': failed[issue.key],
                                            }"
                                            :aria-label="`${issue.key} の実績時間`"
                                            :title="failed[issue.key]"
                                            :disabled="sending[issue.key]"
                                        />
                                        <span class="p-hours__unit">h</span>
                                        <button
                                            type="submit"
                                            class="c-btn c-btn--small p-hours__send"
                                            :class="{
                                                'c-btn--primary': valid(
                                                    issue.key,
                                                ),
                                            }"
                                            :disabled="
                                                !valid(issue.key) ||
                                                sending[issue.key]
                                            "
                                        >
                                            {{
                                                sending[issue.key]
                                                    ? '送信中'
                                                    : '登録'
                                            }}
                                        </button>
                                    </form>
                                </li>
                                <li
                                    v-if="
                                        !full[group.id] &&
                                        group.issues.length > PAGE
                                    "
                                >
                                    <button
                                        type="button"
                                        class="p-hours__more"
                                        @click="full[group.id] = true"
                                    >
                                        残り
                                        {{ group.issues.length - PAGE }}
                                        件を表示
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>
            </div>

            <p
                v-if="
                    (tab === 'type' && typeList.length === 0) ||
                    (tab === 'member' && memberList.length === 0) ||
                    (tab === 'issue' && groups.length === 0)
                "
                class="p-hours__none"
            >
                {{
                    word
                        ? '当てはまるものがありません'
                        : tab === 'issue'
                          ? 'この期間に、完了していて実績が未入力の課題はありません'
                          : 'この期間に当てはまる課題はありません'
                }}
            </p>
            <p v-if="tab !== 'issue' && blank.length > 0" class="p-hours__note">
                この期間に完了した課題のうち {{ blank.length }}
                件は実績時間が未入力のため、時間の集計に入っていません
            </p>
        </section>
    </template>
</template>
