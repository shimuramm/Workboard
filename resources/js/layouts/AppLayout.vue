<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import Icon from '@/components/Icon.vue';
import { applyTheme } from '@/lib/theme';
import { u } from '@/lib/url';

const page = usePage();
const user = computed(() => page.props.auth.user);

watch(
    () => page.props.theme,
    (theme) => theme && applyTheme(theme.mode),
    { immediate: true },
);
const error = computed(() => page.props.flash.error);
const iconBroken = ref(false);

const items = [
    { href: '/board', label: '対応状況', icon: 'board', match: '/board' },
    { href: '/hours', label: '制作部工数管理', icon: 'clock', match: '/hours' },
    { href: '/shares', label: '共有広場', icon: 'folder', match: '/shares' },
    { href: '/settings', label: '設定', icon: 'gear', match: '/settings' },
];

function current(match: string): boolean {
    const base = page.props.base ?? '';

    return page.url.replace(base, '').startsWith(match);
}

function logout() {
    router.post(u('/logout'));
}
</script>

<template>
    <div class="wb">
        <aside class="wb-side">
            <div class="wb-logo">
                <AppLogo :size="26" class="wb-logo__mark" />
                <span class="wb-logo__name">Workboard</span>
            </div>
            <nav class="wb-nav">
                <Link
                    v-for="item in items"
                    :key="item.href"
                    :href="u(item.href)"
                    class="wb-nav__item"
                    :class="{ 'is-current': current(item.match) }"
                    :aria-current="current(item.match) ? 'page' : undefined"
                >
                    <span class="wb-nav__icon"
                        ><Icon :name="item.icon" :size="16"
                    /></span>
                    <span>{{ item.label }}</span>
                </Link>
            </nav>
            <div class="wb-me">
                <img
                    v-if="user?.backlogId && !iconBroken"
                    :src="u(`/board/icon/${user.backlogId}`)"
                    width="32"
                    height="32"
                    alt=""
                    class="wb-me__avatar wb-me__avatar--image"
                    @error="iconBroken = true"
                />
                <span v-else class="wb-me__avatar" aria-hidden="true">{{
                    user?.name.slice(0, 1)
                }}</span>
                <span class="wb-me__text">
                    <span class="wb-me__name">{{ user?.name }}</span>
                    <button type="button" class="wb-me__logout" @click="logout">
                        ログアウト
                    </button>
                </span>
            </div>
        </aside>
        <main class="wb-main">
            <div v-if="error" class="wb-alert" role="alert">{{ error }}</div>
            <slot />
        </main>
    </div>
</template>
