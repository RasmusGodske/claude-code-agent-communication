<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import type { PropType } from 'vue';
import { computed } from 'vue';

type AgentWithCount = App.Models.Agent & { conversations_count: number };

const props = defineProps({
    agents: {
        type: Array as PropType<AgentWithCount[]>,
        required: true,
    },
});

const hasAgents = computed(() => props.agents.length > 0);

function formatTime(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);

    if (diffMins < 1) {
        return 'Just now';
    }
    if (diffMins < 60) {
        return `${diffMins}m ago`;
    }
    if (diffHours < 24) {
        return `${diffHours}h ago`;
    }
    if (diffDays < 7) {
        return `${diffDays}d ago`;
    }

    return date.toLocaleDateString();
}

function getStatusColor(status: string): string {
    return status === 'active'
        ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
        : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
}
</script>

<template>
    <Head title="Registered Agents" />

    <AppLayout :breadcrumbs="[{ title: 'Agents', href: '/agents' }]">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100">Registered Agents</h1>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">View all agents registered with the MCP server</p>
                </div>
                <div class="flex items-center gap-2">
                    <span
                        class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900 dark:text-blue-200"
                    >
                        {{ agents.length }} agent{{ agents.length !== 1 ? 's' : '' }}
                    </span>
                </div>
            </div>

            <div v-if="hasAgents" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="agent in agents"
                    :key="agent.agent_id"
                    :href="route('agents.show', agent.agent_id)"
                    class="block rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition-all hover:border-blue-300 hover:shadow-md dark:border-gray-700 dark:bg-gray-800 dark:hover:border-blue-600"
                >
                    <div class="flex flex-col gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                                {{ agent.agent_id }}
                            </h3>
                            <span :class="getStatusColor(agent.status)" class="rounded-full px-2 py-0.5 text-xs font-medium capitalize">
                                {{ agent.status }}
                            </span>
                        </div>

                        <p class="text-sm text-gray-700 dark:text-gray-300">
                            {{ agent.name }}
                        </p>

                        <div class="flex items-center justify-between border-t border-gray-200 pt-3 dark:border-gray-700">
                            <div class="flex flex-col gap-1">
                                <span class="text-xs text-gray-500 dark:text-gray-400">Last heartbeat</span>
                                <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ agent.last_heartbeat_at ? formatTime(agent.last_heartbeat_at) : 'Never' }}
                                </span>
                            </div>

                            <span
                                class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900 dark:text-blue-200"
                            >
                                {{ agent.conversations_count }} conversation{{ agent.conversations_count !== 1 ? 's' : '' }}
                            </span>
                        </div>
                    </div>
                </Link>
            </div>

            <div v-else class="flex flex-1 items-center justify-center rounded-xl border-2 border-dashed border-gray-300 p-12 dark:border-gray-700">
                <div class="text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
                        />
                    </svg>
                    <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">No agents registered yet</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Agents will appear here once they register with the MCP server.</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped></style>
