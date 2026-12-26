<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHead from '@/components/PageHead.vue';
import SlideGroup from '@/components/SlideGroup.vue';
import { shortDate } from '@/lib/format';
import { u } from '@/lib/url';

type Issue = {
    key: string;
    summary: string;
    project: string;
    projectKey: string;
    status: string;
    assignee: string | null;
    assigneeId: number | null;
    dueDate: string | null;
    updated: string | null;
};

type Row = {
    id: string;
    name: string;
    me: boolean;
    total: number;
    over: number;
    soon: number;
    stale: number;
    parts: number[];
    live: number[];
};

const { ready, board, memberOrder, departments, view } = defineProps<{
    ready: boolean;
    board: {
        fetchedAt: string;
        domain: string;
        me: number | null;
        issues: Issue[];
    } | null;
    myName: string;
    memberOrder: string[];
    departments: Record<string, string>;
    view: {
        statuses: string[];
        department: string;
        sort: 'count' | 'manual';
        picked: string | null;
        list: 'due' | 'stale' | 'project';
    } | null;
}>();

const NONE = 'none';
const LIST_SIZE = 7;
const DAY = 86400000;

const now = new Date();
const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
const soonLimit = new Date(now.getTime() + 7 * DAY).toISOString().slice(0, 10);
const staleLimit = new Date(
    new Date(now).setMonth(now.getMonth() - 2),
).toISOString();

const query = ref('');
const broken = ref<Record<string, boolean>>({});
const order = ref<string[]>([...memberOrder]);
const dragging = ref<string | null>(null);
const pickedId = ref<string | null>(view?.picked ?? null);
const listSort = ref<'due' | 'stale' | 'project'>(view?.list ?? 'due');
const pickedProject = ref<string | null>(null);
const sort = ref<'count' | 'manual'>(view?.sort ?? 'count');
const DEPARTMENTS = [
    { value: 'production', label: '制作' },
    { value: 'fc', label: 'FC' },
];
const memberDepartments = ref<Record<string, string>>({ ...departments });
const department = ref(view?.department ?? 'all');
const assigning = ref(false);
const showAll = ref(false);
const idleOpen = ref(false);
const idleAll = ref(false);
const loading = ref(false);
const statusOpen = ref(false);
const statusBox = ref<HTMLElement | null>(null);
const menuLeft = ref(0);
let openLeft = 0;

const issues = computed(() => board?.issues ?? []);

const syncText = computed(() => {
    if (!ready) {
        return 'Backlog がまだつながっていません';
    }

    if (!board) {
        return 'まだ更新していません';
    }

    const at = new Date(board.fetchedAt);
    const pad = (value: number) => String(value).padStart(2, '0');
    const time = `${pad(at.getHours())}:${pad(at.getMinutes())}`;

    return at.toDateString() === now.toDateString()
        ? `sync ${time}`
        : `sync ${pad(at.getMonth() + 1)}/${pad(at.getDate())} ${time}`;
});

function isOver(issue: Issue): boolean {
    return issue.dueDate !== null && issue.dueDate < today;
}

function isStale(issue: Issue): boolean {
    return issue.updated !== null && issue.updated < staleLimit;
}

function idleDays(issue: Issue): number {
    return Math.floor(
        (now.getTime() - new Date(issue.updated ?? now).getTime()) / DAY,
    );
}

function idleText(issue: Issue): string {
    const days = idleDays(issue);

    if (days >= 365) {
        return `${Math.floor(days / 365)}年`;
    }

    return days >= 60 ? `${Math.floor(days / 30)}か月` : `${days}日`;
}

function isSoon(issue: Issue): boolean {
    return (
        issue.dueDate !== null &&
        issue.dueDate >= today &&
        issue.dueDate <= soonLimit
    );
}

function rowId(issue: Issue): string {
    return issue.assigneeId === null ? NONE : String(issue.assigneeId);
}

const STATUS_GROUPS = [
    /済|完了|クローズ|close|done/i,
    /ペンディング|保留|待ち|pending|hold/i,
    /確認|レビュー|review/i,
    /処理中|対応中|作業中|進行/,
    /未対応|未着手|新規/,
];
const STATUS_ORDER = [4, 3, 2, 1, 0];

function statusGroup(name: string): number {
    const index = STATUS_GROUPS.findIndex((pattern) => pattern.test(name));

    return index === -1 ? STATUS_ORDER.length : STATUS_ORDER[index];
}

const GROUP_NAMES = [
    '未対応',
    '処理中',
    '確認中',
    'ペンディング',
    '済み',
    'そのほか',
];
const GROUP_COLORS = [
    '#ed8077',
    '#4488c5',
    '#e5a63b',
    '#393939',
    '#5eb5a6',
    '#a07cc5',
];
const SHOWN_GROUPS = [1, 2];
const statusOff = ref<Record<string, boolean>>(
    Object.fromEntries(
        (board?.issues ?? [])
            .filter((issue) =>
                view
                    ? !view.statuses.includes(issue.status)
                    : !SHOWN_GROUPS.includes(statusGroup(issue.status)),
            )
            .map((issue) => [issue.status, true]),
    ),
);

const statuses = computed(() => {
    const counts = new Map<string, number>();

    for (const issue of issues.value) {
        counts.set(issue.status, (counts.get(issue.status) ?? 0) + 1);
    }

    return [...counts.entries()]
        .map(([name, count]) => ({ name, count, group: statusGroup(name) }))
        .sort((a, b) => a.group - b.group || b.count - a.count)
        .map((status, index, list) => ({
            ...status,
            first: index > 0 && list[index - 1].group !== status.group,
        }));
});

const shownStatuses = computed(() =>
    statuses.value.filter((status) => !statusOff.value[status.name]),
);

const shownGroups = computed(() =>
    GROUP_NAMES.map((name, index) => ({
        name,
        color: GROUP_COLORS[index],
    })).filter((_, index) =>
        shownStatuses.value.some((status) => status.group === index),
    ),
);

const statusLabel = computed(() => {
    const shown = shownStatuses.value;

    if (shown.length === statuses.value.length) {
        return 'すべて';
    }

    if (shown.length === 0) {
        return '選択なし';
    }

    return shown.map((status) => status.name).join(' / ');
});

const filtered = computed(() => {
    const word = query.value.trim().toLowerCase();

    return issues.value.filter((issue) => {
        if (statusOff.value[issue.status]) {
            return false;
        }

        if (word === '') {
            return true;
        }

        return [
            issue.key,
            issue.summary,
            issue.project,
            issue.assignee ?? '担当なし',
        ].some((text) => text.toLowerCase().includes(word));
    });
});

const sortedBy = (list: Row[]) => {
    const rank = (row: Row) => (row.me ? 0 : row.id === NONE ? 2 : 1);
    const place = (row: Row) => {
        const index = order.value.indexOf(row.id);

        return index === -1 ? order.value.length : index;
    };

    return list.sort(
        (a, b) =>
            Number(a.id === NONE) - Number(b.id === NONE) ||
            (sort.value === 'manual'
                ? place(a) - place(b) || rank(a) - rank(b)
                : 0) ||
            b.total - a.total,
    );
};

const allRows = computed<Row[]>(() => {
    const map = new Map<string, Row>();

    for (const issue of filtered.value) {
        const id = rowId(issue);
        let row = map.get(id);

        if (!row) {
            row = {
                id,
                name: issue.assignee ?? '担当なし',
                me: board?.me !== null && issue.assigneeId === board?.me,
                total: 0,
                over: 0,
                soon: 0,
                stale: 0,
                parts: GROUP_NAMES.map(() => 0),
                live: GROUP_NAMES.map(() => 0),
            };
            map.set(id, row);
        }

        row.total++;
        row.over += isOver(issue) ? 1 : 0;
        row.soon += isSoon(issue) ? 1 : 0;
        row.stale += isStale(issue) ? 1 : 0;
        row.parts[statusGroup(issue.status)]++;

        if (!isStale(issue)) {
            row.live[statusGroup(issue.status)]++;
        }
    }

    return sortedBy([...map.values()]);
});

function inDepartment(row: Row, value: string): boolean {
    if (value === 'all') {
        return true;
    }

    return (
        row.id !== NONE && (memberDepartments.value[row.id] ?? 'none') === value
    );
}

const departmentTabs = computed(() =>
    [
        { value: 'all', label: 'すべて' },
        ...DEPARTMENTS,
        { value: 'none', label: '未設定' },
    ].filter(
        (item) =>
            item.value !== 'none' ||
            allRows.value.some((row) => inDepartment(row, 'none')),
    ),
);

const rows = computed(() =>
    allRows.value.filter((row) => inDepartment(row, department.value)),
);

const people = computed(() => rows.value.filter((row) => row.id !== NONE));
const most = computed(() =>
    Math.max(1, ...people.value.map((row) => row.total)),
);

const selectedRow = computed(
    () =>
        rows.value.find((row) => row.id === pickedId.value) ??
        rows.value[0] ??
        null,
);

const mine = computed(() => {
    const row = selectedRow.value;

    return row ? filtered.value.filter((issue) => rowId(issue) === row.id) : [];
});

const projects = computed(() => {
    const counts = new Map<string, number>();

    for (const issue of mine.value) {
        counts.set(issue.project, (counts.get(issue.project) ?? 0) + 1);
    }

    return [...counts.entries()]
        .sort((a, b) => b[1] - a[1])
        .map(([name, count]) => ({ name, count }));
});

const project = computed(() =>
    projects.value.some((item) => item.name === pickedProject.value)
        ? pickedProject.value
        : null,
);

const selected = computed(() =>
    mine.value
        .filter(
            (issue) =>
                project.value === null || issue.project === project.value,
        )
        .sort((a, b) => {
            const due = (a.dueDate ?? '9999').localeCompare(
                b.dueDate ?? '9999',
            );

            if (listSort.value === 'stale') {
                return (
                    (a.updated ?? '9999').localeCompare(b.updated ?? '9999') ||
                    due
                );
            }

            if (listSort.value === 'project') {
                const place = (name: string) =>
                    projects.value.findIndex((item) => item.name === name);

                return place(a.project) - place(b.project) || due;
            }

            return due;
        }),
);

const active = computed(() =>
    selected.value.filter((issue) => !isStale(issue)),
);

const idle = computed(() =>
    selected.value
        .filter(isStale)
        .sort((a, b) => (a.updated ?? '').localeCompare(b.updated ?? '')),
);

const listed = computed(() =>
    showAll.value ? active.value : active.value.slice(0, LIST_SIZE),
);

const idleListed = computed(() =>
    idleAll.value ? idle.value : idle.value.slice(0, LIST_SIZE),
);

function pick(row: Row) {
    pickedId.value = row.id;
    pickedProject.value = null;
    showAll.value = false;
    idleAll.value = false;
}

function pickProject(name: string) {
    pickedProject.value = project.value === name ? null : name;
    showAll.value = false;
}

const departmentTimers = new Map<string, number>();

function saveDepartment(id: string) {
    departmentTimers.delete(id);
    router.put(
        u('/board/department'),
        {
            member: Number(id),
            department: memberDepartments.value[id] ?? null,
        },
        {
            preserveScroll: true,
            preserveState: true,
            async: true,
            only: ['departments'],
        },
    );
}

function setDepartment(row: Row, value: string | null) {
    const copy = { ...memberDepartments.value };

    if (value === null) {
        delete copy[row.id];
    } else {
        copy[row.id] = value;
    }

    memberDepartments.value = copy;
    window.clearTimeout(departmentTimers.get(row.id));
    departmentTimers.set(
        row.id,
        window.setTimeout(() => saveDepartment(row.id), 400),
    );
}

function flushDepartments() {
    for (const [id, timer] of departmentTimers) {
        window.clearTimeout(timer);
        saveDepartment(id);
    }
}

function toggleAssigning() {
    assigning.value = !assigning.value;

    if (assigning.value) {
        department.value = 'all';
    }

    flushDepartments();
}

function saveOrder() {
    router.put(
        u('/board/members'),
        { order: order.value },
        {
            preserveScroll: true,
            preserveState: true,
            async: true,
            only: ['memberOrder'],
        },
    );
}

function moveTo(id: string, index: number) {
    const shown = rows.value.map((row) => row.id);
    const from = shown.indexOf(id);

    if (from === -1 || index < 0 || index >= shown.length || from === index) {
        return false;
    }

    shown.splice(index, 0, ...shown.splice(from, 1));
    order.value = [
        ...shown,
        ...order.value.filter((item) => !shown.includes(item)),
    ];

    return true;
}

function step(row: Row, amount: number) {
    if (moveTo(row.id, rows.value.indexOf(row) + amount)) {
        saveOrder();
    }
}

function dragStart(row: Row, event: DragEvent) {
    dragging.value = row.id;

    if (event.dataTransfer) {
        const line = (event.target as HTMLElement).closest<HTMLElement>(
            '.p-board__row',
        );

        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', row.id);

        if (line) {
            event.dataTransfer.setDragImage(line, 16, 20);
        }
    }
}

function dragOver(row: Row) {
    if (dragging.value === null || row.id === dragging.value) {
        return;
    }

    moveTo(dragging.value, rows.value.indexOf(row));
}

function dragEnd() {
    if (dragging.value !== null) {
        dragging.value = null;
        saveOrder();
    }
}

function toggleStatusMenu() {
    statusOpen.value = !statusOpen.value;
    menuLeft.value = 0;
    openLeft = statusBox.value?.getBoundingClientRect().left ?? 0;
}

watch(
    statusLabel,
    () => {
        if (statusOpen.value && statusBox.value) {
            menuLeft.value =
                openLeft - statusBox.value.getBoundingClientRect().left;
        }
    },
    { flush: 'post' },
);

let viewTimer: number | undefined;

function saveView() {
    window.clearTimeout(viewTimer);
    viewTimer = undefined;

    router.put(
        u('/board/view'),
        {
            statuses: shownStatuses.value.map((status) => status.name),
            department: department.value,
            sort: sort.value,
            picked: pickedId.value,
            list: listSort.value,
        },
        {
            preserveScroll: true,
            preserveState: true,
            async: true,
            only: ['view'],
        },
    );
}

watch(
    () =>
        [
            shownStatuses.value.map((status) => status.name).join('\n'),
            department.value,
            sort.value,
            pickedId.value,
            listSort.value,
        ].join('\n\n'),
    () => {
        window.clearTimeout(viewTimer);
        viewTimer = window.setTimeout(saveView, 400);
    },
);

watch(
    departmentTabs,
    (tabs) => {
        if (!tabs.some((item) => item.value === department.value)) {
            department.value = 'all';
        }
    },
    { immediate: true },
);

function setAllStatuses(on: boolean) {
    statusOff.value = Object.fromEntries(
        statuses.value.map((status) => [status.name, !on]),
    );
}

function closeStatus(event: Event) {
    if (!statusBox.value?.contains(event.target as Node)) {
        statusOpen.value = false;
    }
}

onMounted(() => document.addEventListener('pointerdown', closeStatus));
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', closeStatus);

    flushDepartments();

    if (viewTimer !== undefined) {
        saveView();
    }
});

function toggleStatus(status: string) {
    statusOff.value = {
        ...statusOff.value,
        [status]: !statusOff.value[status],
    };
}

function refresh() {
    router.post(
        u('/board/refresh'),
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
    <PageHead title="対応状況">
        <p class="c-head__sync" :class="{ 'is-ok': ready && board }">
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
        <label class="c-search">
            <Icon name="search" :size="16" />
            <input
                v-model="query"
                type="search"
                aria-label="絞り込み"
                placeholder="課題・案件・担当者で絞り込み"
            />
        </label>
    </PageHead>

    <section v-if="!ready" class="c-card p-board__empty">
        <div>Backlog と連携すると、ここに課題が表示されます。</div>
        <Link :href="u('/settings#connect')" class="c-btn c-btn--primary"
            >連携設定を開く</Link
        >
    </section>

    <section v-else-if="!board" class="c-card p-board__empty">
        <div>
            まだ Backlog
            から課題を読み込んでいません。最初の読み込みには1分ほどかかります。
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

    <template v-else>
        <div class="p-board__tools">
            <SlideGroup
                class="c-seg p-board__tabs"
                role="group"
                aria-label="部署"
            >
                <button
                    v-for="item in departmentTabs"
                    :key="item.value"
                    type="button"
                    class="c-seg__item"
                    :class="{ 'is-on': department === item.value }"
                    :aria-pressed="department === item.value"
                    :disabled="assigning"
                    @click="department = item.value"
                >
                    {{ item.label }}
                </button>
            </SlideGroup>
            <button
                type="button"
                class="p-board__assign"
                :class="{ 'is-on': assigning }"
                :aria-pressed="assigning"
                :aria-label="
                    assigning ? '振り分けを終える' : '部署を振り分ける'
                "
                :title="assigning ? '振り分けを終える' : '部署を振り分ける'"
                @click="toggleAssigning"
            >
                <Icon :name="assigning ? 'check' : 'gear'" :size="16" />
            </button>
            <div class="p-board__legend">
                <span v-for="group in shownGroups" :key="group.name"
                    ><i :style="{ background: group.color }"></i
                    >{{ group.name }}</span
                >
                <span v-if="allRows.some((row) => row.stale)"
                    ><i class="p-board__rest"></i>2か月以上動きなし</span
                >
            </div>
            <div
                ref="statusBox"
                class="c-select"
                @keydown.esc="statusOpen = false"
            >
                <button
                    type="button"
                    class="c-btn c-select__button"
                    :aria-expanded="statusOpen"
                    aria-controls="status-menu"
                    @click="toggleStatusMenu"
                >
                    <span class="c-select__label">状態</span>
                    <span class="c-select__value">{{ statusLabel }}</span>
                    <Icon name="down" :size="16" />
                </button>
                <div
                    v-show="statusOpen"
                    id="status-menu"
                    class="c-select__menu"
                    :style="{ left: `${menuLeft}px` }"
                    role="group"
                    aria-label="表示する状態"
                >
                    <label
                        v-for="status in statuses"
                        :key="status.name"
                        class="c-select__item"
                        :class="{ 'is-first': status.first }"
                    >
                        <input
                            type="checkbox"
                            :checked="!statusOff[status.name]"
                            @change="toggleStatus(status.name)"
                        />
                        <span class="c-select__check">
                            <Icon name="check" :size="14" />
                        </span>
                        <span
                            class="c-select__dot"
                            :style="{ background: GROUP_COLORS[status.group] }"
                        ></span>
                        <span class="c-select__name">{{ status.name }}</span>
                        <span class="c-select__count">{{ status.count }}</span>
                    </label>
                    <div class="c-select__foot">
                        <button
                            type="button"
                            class="c-text-btn"
                            @click="setAllStatuses(true)"
                        >
                            すべて選ぶ
                        </button>
                        <button
                            type="button"
                            class="c-text-btn"
                            @click="setAllStatuses(false)"
                        >
                            すべて外す
                        </button>
                    </div>
                </div>
            </div>
            <label class="p-share__sort">
                <select v-model="sort" aria-label="並び順">
                    <option value="count">多い順</option>
                    <option value="manual">並べた順</option>
                </select>
                <Icon name="down" :size="14" />
            </label>
        </div>

        <div class="p-board__cols">
            <section class="c-card p-board__rank">
                <template v-if="rows.length">
                    <div
                        v-for="row in rows"
                        :key="row.id"
                        class="p-board__row"
                        :class="{
                            'is-on': selectedRow?.id === row.id,
                            'is-dragging': dragging === row.id,
                        }"
                        @dragover.prevent="dragOver(row)"
                        @drop.prevent
                    >
                        <button
                            v-if="sort === 'manual'"
                            type="button"
                            class="p-board__grip"
                            draggable="true"
                            :aria-label="`${row.name} の順番を変える（上下の矢印キーでも動かせます）`"
                            title="ドラッグで並べ替え"
                            @dragstart="dragStart(row, $event)"
                            @dragend="dragEnd"
                            @keydown.up.prevent="step(row, -1)"
                            @keydown.down.prevent="step(row, 1)"
                        >
                            <Icon name="grip" :size="16" />
                        </button>
                        <button
                            type="button"
                            class="p-board__pick"
                            :aria-pressed="selectedRow?.id === row.id"
                            :aria-label="`${row.name} ${row.total}件${row.over ? `、期限切れ ${row.over}件` : ''}${row.stale ? `、2か月以上動きなし ${row.stale}件` : ''}`"
                            @click="pick(row)"
                        >
                            <img
                                v-if="row.id !== NONE && !broken[row.id]"
                                :src="u(`/board/icon/${row.id}`)"
                                width="32"
                                height="32"
                                alt=""
                                loading="lazy"
                                class="c-avatar c-avatar--image p-board__face"
                                @error="broken[row.id] = true"
                            />
                            <span
                                v-else
                                class="c-avatar p-board__face"
                                :class="{ 'is-me': row.me }"
                                aria-hidden="true"
                                >{{
                                    row.id === NONE ? '–' : row.name.slice(0, 1)
                                }}</span
                            >
                            <span class="p-board__name">{{ row.name }}</span>
                        </button>
                        <SlideGroup
                            v-if="assigning && row.id !== NONE"
                            tag="span"
                            class="p-board__choose"
                            role="group"
                            :aria-label="`${row.name} の部署`"
                        >
                            <button
                                v-for="item in DEPARTMENTS"
                                :key="item.value"
                                type="button"
                                class="p-board__choice"
                                :class="{
                                    'is-on':
                                        memberDepartments[row.id] ===
                                        item.value,
                                }"
                                :aria-pressed="
                                    memberDepartments[row.id] === item.value
                                "
                                @click="setDepartment(row, item.value)"
                            >
                                {{ item.label }}
                            </button>
                            <button
                                type="button"
                                class="p-board__choice"
                                :class="{ 'is-on': !memberDepartments[row.id] }"
                                :aria-pressed="!memberDepartments[row.id]"
                                @click="setDepartment(row, null)"
                            >
                                未設定
                            </button>
                        </SlideGroup>
                        <span
                            v-else-if="assigning"
                            class="p-board__choose is-blank"
                        ></span>
                        <span class="p-board__bar">
                            <span
                                class="p-board__fill"
                                :style="{ flexGrow: row.total }"
                            >
                                <template
                                    v-for="(count, index) in row.live"
                                    :key="index"
                                >
                                    <i
                                        v-if="count"
                                        :style="{
                                            flexGrow: count,
                                            background: GROUP_COLORS[index],
                                        }"
                                    ></i>
                                </template>
                                <i
                                    v-if="row.stale"
                                    class="p-board__rest"
                                    :style="{ flexGrow: row.stale }"
                                ></i>
                            </span>
                            <span
                                :style="{
                                    flexGrow: Math.max(0, most - row.total),
                                }"
                            ></span>
                            <span class="p-board__total">{{ row.total }}</span>
                        </span>
                        <span class="p-board__flag">
                            <span
                                v-if="row.over"
                                class="p-board__over"
                                :title="`期限切れ ${row.over}件`"
                            >
                                <Icon name="flame" :size="12" />{{ row.over }}
                            </span>
                        </span>
                        <span class="p-board__flag">
                            <span
                                v-if="row.stale"
                                class="p-board__idle"
                                :title="`2か月以上動きなし ${row.stale}件`"
                            >
                                <Icon name="clock" :size="12" />{{ row.stale }}
                            </span>
                        </span>
                    </div>
                </template>
                <div v-else class="p-board__none">
                    当てはまる課題がありません。
                </div>
            </section>

            <section v-if="selectedRow" class="c-card p-board__detail">
                <div class="p-board__who">
                    <img
                        v-if="
                            selectedRow.id !== NONE && !broken[selectedRow.id]
                        "
                        :src="u(`/board/icon/${selectedRow.id}`)"
                        width="44"
                        height="44"
                        alt=""
                        class="c-avatar c-avatar--image p-board__face p-board__face--large"
                        @error="broken[selectedRow.id] = true"
                    />
                    <span
                        v-else
                        class="c-avatar p-board__face p-board__face--large"
                        :class="{ 'is-me': selectedRow.me }"
                        aria-hidden="true"
                        >{{
                            selectedRow.id === NONE
                                ? '–'
                                : selectedRow.name.slice(0, 1)
                        }}</span
                    >
                    <div class="p-board__who-text">
                        <h2 class="p-board__detail-title">
                            {{ selectedRow.name }}
                        </h2>
                    </div>
                </div>

                <dl class="p-board__stats">
                    <div>
                        <dt>件数</dt>
                        <dd>{{ selectedRow.total }}</dd>
                    </div>
                    <template
                        v-for="(count, index) in selectedRow.parts"
                        :key="index"
                    >
                        <div v-if="count">
                            <dt>{{ GROUP_NAMES[index] }}</dt>
                            <dd>{{ count }}</dd>
                        </div>
                    </template>
                    <div>
                        <dt>期限切れ</dt>
                        <dd :class="{ 'is-hot': selectedRow.over }">
                            {{ selectedRow.over }}
                        </dd>
                    </div>
                </dl>

                <button
                    v-for="item in projects"
                    :key="item.name"
                    type="button"
                    class="p-board__project"
                    :class="{
                        'is-on': project === item.name,
                        'is-off': project !== null && project !== item.name,
                    }"
                    :aria-pressed="project === item.name"
                    @click="pickProject(item.name)"
                >
                    <span class="p-board__project-name">{{ item.name }}</span>
                    <span class="p-board__project-bar">
                        <i :style="{ flexGrow: item.count }"></i>
                        <span
                            :style="{
                                flexGrow: projects[0].count - item.count,
                            }"
                        ></span>
                        <b>{{ item.count }}</b>
                    </span>
                </button>

                <div class="p-board__sub p-board__order">
                    <span>{{ project ?? 'すべて' }}</span>
                    <label>
                        <select
                            v-model="listSort"
                            aria-label="課題の並び順"
                            @change="showAll = false"
                        >
                            <option value="due">期限が近い順</option>
                            <option value="stale">更新が古い順</option>
                            <option value="project">案件ごと</option>
                        </select>
                        <Icon name="down" :size="12" />
                    </label>
                </div>
                <template v-for="(issue, index) in listed" :key="issue.key">
                    <div
                        v-if="
                            listSort === 'project' &&
                            project === null &&
                            issue.project !== listed[index - 1]?.project
                        "
                        class="p-board__group"
                    >
                        {{ issue.project }}
                    </div>
                    <a
                        :href="`https://${board.domain}/view/${issue.key}`"
                        target="_blank"
                        rel="noopener"
                        class="p-board__issue"
                    >
                        <span class="p-board__issue-text">
                            <span class="p-board__issue-title">{{
                                issue.summary
                            }}</span>
                            <span class="p-board__issue-meta"
                                >{{ issue.key }} ・ {{ issue.project }}</span
                            >
                        </span>
                        <span
                            class="p-board__issue-status"
                            :style="{
                                '--tone':
                                    GROUP_COLORS[statusGroup(issue.status)],
                            }"
                        >
                            <i></i>{{ issue.status }}
                        </span>
                        <span
                            class="p-board__issue-due"
                            :title="isOver(issue) ? '期限切れ' : undefined"
                            :class="{
                                'is-over': isOver(issue),
                                'is-soon': isSoon(issue),
                            }"
                        >
                            <template v-if="issue.dueDate">
                                <Icon
                                    v-if="isOver(issue)"
                                    name="flame"
                                    :size="12"
                                />{{ shortDate(issue.dueDate) }}
                            </template>
                        </span>
                    </a>
                </template>
                <div v-if="!active.length" class="p-board__quiet">
                    動いている課題はありません。
                </div>
                <button
                    v-if="active.length > LIST_SIZE && !showAll"
                    type="button"
                    class="c-text-btn p-board__more"
                    @click="showAll = true"
                >
                    残り {{ active.length - LIST_SIZE }}件を表示
                </button>
                <div
                    v-if="idle.length"
                    class="p-board__idles"
                    :class="{ 'is-open': idleOpen }"
                >
                    <button
                        type="button"
                        class="p-board__fold"
                        :aria-expanded="idleOpen"
                        @click="idleOpen = !idleOpen"
                    >
                        <Icon name="clock" :size="14" />
                        <span>2か月以上動きなし</span>
                        <b>{{ idle.length }}</b>件
                        <Icon name="down" :size="14" />
                    </button>
                    <template v-if="idleOpen">
                        <a
                            v-for="issue in idleListed"
                            :key="issue.key"
                            :href="`https://${board.domain}/view/${issue.key}`"
                            target="_blank"
                            rel="noopener"
                            class="p-board__issue p-board__issue--idle"
                        >
                            <span class="p-board__issue-text">
                                <span class="p-board__issue-title">{{
                                    issue.summary
                                }}</span>
                                <span class="p-board__issue-meta"
                                    >{{ issue.key }} ・
                                    {{ issue.project }}</span
                                >
                            </span>
                            <span
                                class="p-board__issue-status"
                                :style="{
                                    '--tone':
                                        GROUP_COLORS[statusGroup(issue.status)],
                                }"
                            >
                                <i></i>{{ issue.status }}
                            </span>
                            <span
                                class="p-board__issue-age"
                                :title="`最後の更新から ${idleDays(issue)}日`"
                                >{{ idleText(issue) }}</span
                            >
                        </a>
                        <button
                            v-if="idle.length > LIST_SIZE && !idleAll"
                            type="button"
                            class="c-text-btn p-board__more"
                            @click="idleAll = true"
                        >
                            残り {{ idle.length - LIST_SIZE }}件を表示
                        </button>
                    </template>
                </div>
            </section>
        </div>
    </template>
</template>
