<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Icon from '@/components/Icon.vue';
import { monthDayTime, shortDate } from '@/lib/format';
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
    cells: number[];
};

const { ready, board, hiddenStatuses } = defineProps<{
    ready: boolean;
    board: {
        fetchedAt: string;
        domain: string;
        me: number | null;
        issues: Issue[];
    } | null;
    myName: string;
    hiddenStatuses: string[];
}>();

const NONE = 'none';
const OTHER = 'その他';
const MAX_COLUMNS = 6;
const MAX_STATUSES = 6;
const LIST_SIZE = 5;
const RECENT_DAYS = 30;
const DAY = 86400000;

const now = new Date();
const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
const soonLimit = new Date(now.getTime() + 7 * DAY).toISOString().slice(0, 10);
const recentLimit = now.getTime() - RECENT_DAYS * DAY;

const query = ref('');
const overdueOnly = ref(false);
const recentOnly = ref(true);
const statusOff = ref<Record<string, boolean>>(
    Object.fromEntries(hiddenStatuses.map((s) => [s, true])),
);
const picked = ref<{ row: string; column: string } | null>(null);
const showAll = ref(false);
const loading = ref(false);

const issues = computed(() => board?.issues ?? []);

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

const statuses = computed(() => {
    const counts = new Map<string, number>();

    for (const issue of issues.value) {
        counts.set(issue.status, (counts.get(issue.status) ?? 0) + 1);
    }

    return [...counts.entries()]
        .sort((a, b) => b[1] - a[1])
        .slice(0, MAX_STATUSES)
        .map(([name]) => name);
});

const filtered = computed(() => {
    const word = query.value.trim().toLowerCase();

    return issues.value.filter((issue) => {
        if (statusOff.value[issue.status]) {
            return false;
        }

        if (overdueOnly.value && !isOver(issue)) {
            return false;
        }

        if (recentOnly.value) {
            const recent =
                issue.updated !== null &&
                new Date(issue.updated).getTime() >= recentLimit;
            const upcoming = issue.dueDate !== null && issue.dueDate >= today;

            if (!recent && !upcoming) {
                return false;
            }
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

    const sorted = [...counts.entries()]
        .sort((a, b) => b[1] - a[1])
        .map(([name]) => name);

    return sorted.length > MAX_COLUMNS
        ? [...sorted.slice(0, MAX_COLUMNS), OTHER]
        : sorted;
});

function columnOf(issue: Issue): string {
    return columns.value.includes(issue.project) ? issue.project : OTHER;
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

    return [...map.values()].sort(
        (a, b) => rank(a) - rank(b) || b.total - a.total,
    );
});

const kpi = computed(() => ({
    total: filtered.value.length,
    people: rows.value.filter((row) => row.id !== NONE).length,
    over: filtered.value.filter(isOver).length,
    soon: filtered.value.filter(isSoon).length,
}));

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
    <Head title="対応状況" />

    <div class="c-head">
        <div class="c-head__main">
            <h1 class="c-head__title">対応状況</h1>
            <div v-if="board" class="c-head__sub">
                {{ monthDayTime(board.fetchedAt) }} 時点<template
                    v-if="recentOnly"
                >
                    ・ 最近動いた課題を表示中</template
                >
            </div>
        </div>
        <template v-if="board">
            <label class="c-search">
                <Icon name="search" />
                <input
                    v-model="query"
                    type="search"
                    aria-label="絞り込み"
                    placeholder="課題・案件・担当者で絞り込み"
                />
            </label>
            <button
                type="button"
                class="c-btn c-btn--primary"
                :disabled="loading"
                @click="refresh"
            >
                <Icon name="refresh" />{{
                    loading ? '読み込み中…' : '最新にする'
                }}
            </button>
        </template>
    </div>

    <section v-if="!ready" class="c-card p-board__empty">
        <div>Backlog と連携すると、ここに課題が表示されます。</div>
        <Link :href="u('/connect')" class="c-btn c-btn--primary"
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
        <section class="c-card p-board__kpi">
            <div class="p-board__kpi-item">
                <div class="p-board__kpi-num">{{ kpi.total }}</div>
                <div class="p-board__kpi-label">表示中の課題</div>
            </div>
            <div class="p-board__kpi-item">
                <div class="p-board__kpi-num">{{ kpi.people }}</div>
                <div class="p-board__kpi-label">担当者</div>
            </div>
            <div class="p-board__kpi-item">
                <div class="p-board__kpi-num is-alert">{{ kpi.over }}</div>
                <div class="p-board__kpi-label">期限切れ</div>
            </div>
            <div class="p-board__kpi-item">
                <div class="p-board__kpi-num">{{ kpi.soon }}</div>
                <div class="p-board__kpi-label">7日以内に期限</div>
            </div>
        </section>

        <div class="c-chips">
            <button
                v-for="status in statuses"
                :key="status"
                type="button"
                class="c-btn"
                :class="{ 'is-on': !statusOff[status] }"
                :aria-pressed="!statusOff[status]"
                @click="toggleStatus(status)"
            >
                {{ status }}
            </button>
            <button
                type="button"
                class="c-btn"
                :class="{ 'is-on': overdueOnly }"
                :aria-pressed="overdueOnly"
                @click="overdueOnly = !overdueOnly"
            >
                期限切れだけ
            </button>
            <button
                type="button"
                class="c-btn c-chips__end"
                :class="{ 'is-on': recentOnly }"
                :aria-pressed="recentOnly"
                @click="recentOnly = !recentOnly"
            >
                最近動いた課題だけ
            </button>
        </div>

        <div class="p-board__cols">
            <section class="c-card p-board__matrix">
                <div class="p-board__matrix-head">
                    <h2 class="p-board__h2">誰が・どの案件を</h2>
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
                            <tr v-for="row in rows" :key="row.id">
                                <th scope="row">
                                    <div class="p-board__person">
                                        <span
                                            class="c-avatar"
                                            :class="{ 'is-me': row.me }"
                                            aria-hidden="true"
                                            >{{
                                                row.id === NONE
                                                    ? '–'
                                                    : row.name.slice(0, 1)
                                            }}</span
                                        >
                                        <span>{{ row.name }}</span>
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
