<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import type { PropType } from 'vue';
import { computed } from 'vue';

type ConversationListItemData = App.Data.Inertia.ConversationListItemData;

const props = defineProps({
    agent: {
        type: Object as PropType<App.Models.Agent>,
        required: true,
    },
    conversations: {
        type: Array as PropType<ConversationListItemData[]>,
        required: true,
    },
});

const breadcrumbs = computed(() => [
    { title: 'Agents', href: route('agents.index') },
    { title: props.agent.agent_id, href: route('agents.show', props.agent.agent_id) },
]);

const hasConversations = computed(() => props.conversations.length > 0);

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

function formatFullTimestamp(dateString: string): string {
    const date = new Date(dateString);
    return date.toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
}

function getStatusColor(status: string): string {
    return status === 'active'
        ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'
        : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
}

function getParticipantNames(conversation: ConversationListItemData): string {
    return conversation.conversation.participants.map(p => p.agent_id).join(', ');
}
</script>

<template>
    <Head :title="`Agent: ${agent.agent_id}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1">
                        <div class="mb-3 flex items-center gap-3">
                            <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100">
                                {{ agent.agent_id }}
                            </h1>
                            <span :class="getStatusColor(agent.status)" class="rounded-full px-3 py-1 text-sm font-medium capitalize">
                                {{ agent.status }}
                            </span>
                        </div>

                        <p class="mb-4 text-lg text-gray-700 dark:text-gray-300">
                            {{ agent.name }}
                        </p>

                        <p v-if="agent.description" class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                            {{ agent.description }}
                        </p>

                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-700">
                                <span class="text-xs text-gray-500 dark:text-gray-400">Last Heartbeat</span>
                                <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ agent.last_heartbeat_at ? formatTime(agent.last_heartbeat_at) : 'Never' }}
                                </p>
                                <p v-if="agent.last_heartbeat_at" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ formatFullTimestamp(agent.last_heartbeat_at) }}
                                </p>
                            </div>

                            <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-700">
                                <span class="text-xs text-gray-500 dark:text-gray-400">Registered</span>
                                <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ agent.created_at ? formatFullTimestamp(agent.created_at) : 'Unknown' }}
                                </p>
                            </div>

                            <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-700">
                                <span class="text-xs text-gray-500 dark:text-gray-400">Conversations</span>
                                <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ conversations.length }} active</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <h2 class="mb-4 text-xl font-semibold text-gray-900 dark:text-gray-100">Conversations</h2>

                <div v-if="hasConversations" class="flex flex-col gap-3">
                    <Link
                        v-for="item in conversations"
                        :key="item.conversation.id"
                        :href="route('conversations.show', item.conversation.id)"
                        class="block rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition-all hover:border-blue-300 hover:shadow-md dark:border-gray-700 dark:bg-gray-800 dark:hover:border-blue-600"
                    >
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="mb-2 flex items-center gap-2">
                                    <h3 class="truncate text-lg font-semibold text-gray-900 dark:text-gray-100">
                                        {{ item.conversation.title || getParticipantNames(item) }}
                                    </h3>
                                </div>

                                <div class="mb-3 flex flex-wrap items-center gap-2">
                                    <span
                                        v-for="participant in item.conversation.participants"
                                        :key="participant.agent_id"
                                        class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800 dark:bg-gray-700 dark:text-gray-200"
                                    >
                                        {{ participant.agent_id }}
                                    </span>
                                </div>

                                <div v-if="item.last_message" class="flex items-start gap-2">
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ item.last_message.agent.agent_id }}:
                                    </span>
                                    <p class="flex-1 truncate text-sm text-gray-600 dark:text-gray-400">
                                        {{ item.last_message.content }}
                                    </p>
                                </div>
                                <div v-else class="text-sm text-gray-500 italic dark:text-gray-500">No messages yet</div>
                            </div>

                            <div class="flex flex-shrink-0 flex-col items-end gap-2">
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ formatTime(item.conversation.updated_at) }}
                                </span>
                                <span
                                    class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900 dark:text-blue-200"
                                >
                                    {{ item.message_count }} message{{ item.message_count !== 1 ? 's' : '' }}
                                </span>
                            </div>
                        </div>
                    </Link>
                </div>

                <div v-else class="rounded-xl border-2 border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                    <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"
                        />
                    </svg>
                    <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">No conversations yet</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">This agent hasn't joined any conversations yet.</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped></style>
