<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import PageHead from '@/components/PageHead.vue';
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
    hidden: boolean;
    total: number;
    over: number;
    cells: number[];
};

const { ready, board, hiddenStatuses, hiddenMembers, memberOrder } =
    defineProps<{
        ready: boolean;
        board: {
            fetchedAt: string;
            domain: string;
            me: number | null;
            issues: Issue[];
        } | null;
        myName: string;
        hiddenStatuses: string[];
        hiddenMembers: string[];
        memberOrder: string[];
    }>();

const NONE = 'none';
const LIST_SIZE = 5;
const DAY = 86400000;

const now = new Date();
const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
const soonLimit = new Date(now.getTime() + 7 * DAY).toISOString().slice(0, 10);

const query = ref('');
const statusOff = ref<Record<string, boolean>>(
    Object.fromEntries(hiddenStatuses.map((s) => [s, true])),
);
const broken = ref<Record<string, boolean>>({});
const hiddenIds = ref<string[]>([...hiddenMembers]);
const order = ref<string[]>([...memberOrder]);
const dragging = ref<string | null>(null);
const picked = ref<{ row: string; column: string } | null>(null);
const showAll = ref(false);
const loading = ref(false);
const statusOpen = ref(false);
const statusBox = ref<HTMLElement | null>(null);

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

const columns = computed(() => {
    const counts = new Map<string, number>();

    for (const issue of filtered.value) {
        counts.set(issue.project, (counts.get(issue.project) ?? 0) + 1);
    }

    return [...counts.entries()]
        .sort((a, b) => b[1] - a[1])
        .map(([name]) => name);
});

function columnOf(issue: Issue): string {
    return issue.project;
}

const rows = computed<Row[]>(() => {
    const map = new Map<string, Row>();

    for (const issue of filtered.value) {
        const id = rowId(issue);
        let row = map.get(id);

        if (!row) {
            row = {
                id,
                name: issue.assignee ?? '担当なし',
                me: board?.me !== null && issue.assigneeId === board?.me,
                hidden: hiddenIds.value.includes(id),
                total: 0,
                over: 0,
                cells: columns.value.map(() => 0),
            };
            map.set(id, row);
        }

        row.total++;
        row.over += isOver(issue) ? 1 : 0;
        row.cells[columns.value.indexOf(columnOf(issue))]++;
    }

    const rank = (row: Row) => (row.me ? 0 : row.id === NONE ? 2 : 1);
    const place = (row: Row) => {
        const index = order.value.indexOf(row.id);

        return index === -1 ? order.value.length : index;
    };

    return [...map.values()].sort(
        (a, b) =>
            Number(a.hidden) - Number(b.hidden) ||
            place(a) - place(b) ||
            rank(a) - rank(b) ||
            b.total - a.total,
    );
});

const selection = computed(() => {
    const current = picked.value;

    if (
        current &&
        rows.value.some((row) => row.id === current.row) &&
        columns.value.includes(current.column)
    ) {
        return current;
    }

    const row = rows.value[0];

    if (!row) {
        return null;
    }

    return {
        row: row.id,
        column: columns.value[row.cells.indexOf(Math.max(...row.cells))],
    };
});

const selectedRow = computed(
    () => rows.value.find((row) => row.id === selection.value?.row) ?? null,
);

const selected = computed(() => {
    const current = selection.value;

    if (!current) {
        return [];
    }

    return filtered.value
        .filter(
            (issue) =>
                rowId(issue) === current.row &&
                columnOf(issue) === current.column,
        )
        .sort((a, b) =>
            (a.dueDate ?? '9999').localeCompare(b.dueDate ?? '9999'),
        );
});

const listed = computed(() =>
    showAll.value ? selected.value : selected.value.slice(0, LIST_SIZE),
);

function level(count: number): number {
    return count === 0 ? 0 : count < 3 ? 1 : count < 8 ? 2 : count < 12 ? 3 : 4;
}

function isSelected(row: Row, index: number): boolean {
    return (
        selection.value?.row === row.id &&
        selection.value.column === columns.value[index]
    );
}

function pick(row: Row, index: number) {
    picked.value = { row: row.id, column: columns.value[index] };
    showAll.value = false;
}

function toggleMember(row: Row) {
    hiddenIds.value = row.hidden
        ? hiddenIds.value.filter((id) => id !== row.id)
        : [...hiddenIds.value, row.id];

    router.put(
        u('/board/members'),
        { hidden: hiddenIds.value },
        { preserveScroll: true, preserveState: true },
    );
}

function saveOrder() {
    router.put(
        u('/board/members'),
        { order: order.value },
        { preserveScroll: true, preserveState: true },
    );
}

function moveTo(id: string, index: number) {
    const shown = rows.value.filter((row) => !row.hidden).map((row) => row.id);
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
    const shown = rows.value.filter((item) => !item.hidden);

    if (moveTo(row.id, shown.indexOf(row) + amount)) {
        saveOrder();
    }
}

function dragStart(row: Row, event: DragEvent) {
    dragging.value = row.id;

    if (event.dataTransfer) {
        const line = (event.target as HTMLElement).closest('tr');

        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', row.id);

        if (line) {
            event.dataTransfer.setDragImage(line, 16, 20);
        }
    }
}

function dragOver(row: Row) {
    if (dragging.value === null || row.hidden || row.id === dragging.value) {
        return;
    }

    moveTo(
        dragging.value,
        rows.value.filter((item) => !item.hidden).indexOf(row),
    );
}

function dragEnd() {
    if (dragging.value !== null) {
        dragging.value = null;
        saveOrder();
    }
}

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
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeStatus));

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
        <div class="c-chips">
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
                    @click="statusOpen = !statusOpen"
                >
                    <span class="c-select__label">状態</span>
                    <span class="c-select__value">{{ statusLabel }}</span>
                    <Icon name="down" :size="16" />
                </button>
                <div
                    v-show="statusOpen"
                    id="status-menu"
                    class="c-select__menu"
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
        </div>

        <div class="p-board__cols">
            <section class="c-card p-board__matrix">
                <div class="p-board__matrix-head">
                    <div class="p-board__legend">
                        <span><i style="background: var(--h1)"></i>1〜2</span>
                        <span><i style="background: var(--h2)"></i>3〜7</span>
                        <span><i style="background: var(--h3)"></i>8〜11</span>
                        <span><i style="background: var(--h4)"></i>12〜</span>
                    </div>
                </div>
                <div v-if="rows.length" class="p-board__scroll">
                    <table class="p-board__table">
                        <thead>
                            <tr>
                                <th scope="col" class="is-left">担当者</th>
                                <th scope="col" class="is-right">合計</th>
                                <th scope="col" class="is-right">期限切れ</th>
                                <th
                                    v-for="column in columns"
                                    :key="column"
                                    scope="col"
                                >
                                    {{ column }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in rows"
                                :key="row.id"
                                :class="{
                                    'is-hidden': row.hidden,
                                    'is-dragging': dragging === row.id,
                                }"
                                @dragover.prevent="dragOver(row)"
                                @drop.prevent
                            >
                                <th scope="row">
                                    <div class="p-board__person">
                                        <button
                                            type="button"
                                            class="p-board__grip"
                                            :disabled="row.hidden"
                                            :draggable="!row.hidden"
                                            :aria-label="`${row.name} の順番を変える（上下の矢印キーでも動かせます）`"
                                            title="ドラッグで並べ替え"
                                            @dragstart="dragStart(row, $event)"
                                            @dragend="dragEnd"
                                            @keydown.up.prevent="step(row, -1)"
                                            @keydown.down.prevent="step(row, 1)"
                                        >
                                            <Icon name="grip" :size="16" />
                                        </button>
                                        <img
                                            v-if="
                                                row.id !== NONE &&
                                                !broken[row.id]
                                            "
                                            :src="u(`/board/icon/${row.id}`)"
                                            width="28"
                                            height="28"
                                            alt=""
                                            loading="lazy"
                                            class="c-avatar c-avatar--image"
                                            @error="broken[row.id] = true"
                                        />
                                        <span
                                            v-else
                                            class="c-avatar"
                                            :class="{ 'is-me': row.me }"
                                            aria-hidden="true"
                                            >{{
                                                row.id === NONE
                                                    ? '–'
                                                    : row.name.slice(0, 1)
                                            }}</span
                                        >
                                        <span class="p-board__name">{{
                                            row.name
                                        }}</span>
                                        <button
                                            type="button"
                                            class="p-board__hide"
                                            :aria-label="
                                                row.hidden
                                                    ? `${row.name} を表示する`
                                                    : `${row.name} を非表示にする`
                                            "
                                            :title="
                                                row.hidden
                                                    ? '表示する'
                                                    : '非表示にする'
                                            "
                                            @click="toggleMember(row)"
                                        >
                                            <Icon
                                                :name="
                                                    row.hidden
                                                        ? 'eye-off'
                                                        : 'eye'
                                                "
                                                :size="16"
                                            />
                                        </button>
                                    </div>
                                </th>
                                <td class="is-right">
                                    <span class="p-board__total">{{
                                        row.total
                                    }}</span>
                                </td>
                                <td class="is-right">
                                    <span
                                        v-if="row.over"
                                        class="p-board__over"
                                        >{{ row.over }}</span
                                    >
                                    <span v-else class="p-board__none">–</span>
                                </td>
                                <td
                                    v-for="(count, index) in row.cells"
                                    :key="columns[index]"
                                >
                                    <button
                                        type="button"
                                        class="p-board__cell"
                                        :class="[
                                            `is-l${level(count)}`,
                                            {
                                                'is-selected': isSelected(
                                                    row,
                                                    index,
                                                ),
                                            },
                                        ]"
                                        :disabled="count === 0"
                                        :aria-label="`${row.name} ${columns[index]} ${count}件`"
                                        :aria-pressed="isSelected(row, index)"
                                        @click="pick(row, index)"
                                    >
                                        {{ count || '·' }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-board__none">
                    当てはまる課題がありません。
                </div>
            </section>

            <section
                v-if="selection && selectedRow"
                class="c-card p-board__detail"
            >
                <div class="p-board__detail-label">選択中</div>
                <h2 class="p-board__detail-title">
                    {{ selectedRow.name }} × {{ selection.column }}
                </h2>
                <div class="p-board__detail-sum">
                    {{ selected.length }}件 ・ 期限切れ
                    {{ selected.filter(isOver).length }}件 ・ 7日以内に期限
                    {{ selected.filter(isSoon).length }}件
                </div>
                <a
                    v-for="issue in listed"
                    :key="issue.key"
                    :href="`https://${board.domain}/view/${issue.key}`"
                    target="_blank"
                    rel="noopener"
                    class="p-board__issue"
                >
                    <span class="p-board__issue-meta">
                        <span
                            class="c-pill"
                            :class="{
                                'c-pill--solid': issue.status === '処理中',
                                'c-pill--line': issue.status === '未対応',
                            }"
                            >{{ issue.status }}</span
                        >
                        <span class="p-board__issue-key">{{ issue.key }}</span>
                        <span
                            v-if="issue.dueDate"
                            class="c-due p-board__issue-due"
                            :class="{
                                'is-over': isOver(issue),
                                'is-soon': isSoon(issue),
                            }"
                        >
                            期限 {{ shortDate(issue.dueDate) }}
                        </span>
                    </span>
                    <span class="p-board__issue-title">{{
                        issue.summary
                    }}</span>
                </a>
                <button
                    v-if="selected.length > LIST_SIZE && !showAll"
                    type="button"
                    class="c-text-btn p-board__more"
                    @click="showAll = true"
                >
                    残り {{ selected.length - LIST_SIZE }}件を表示
                </button>
            </section>
        </div>
    </template>
</template>
