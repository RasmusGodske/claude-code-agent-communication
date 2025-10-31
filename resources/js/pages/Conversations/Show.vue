<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { ConversationData, MessageData } from '@/types/generated';
import { Head, Link } from '@inertiajs/vue3';
import type { PropType } from 'vue';
import { computed, ref } from 'vue';

// Props
const props = defineProps({
    conversation: {
        type: Object as PropType<ConversationData>,
        required: true,
    },
    messages: {
        type: Array as PropType<MessageData[]>,
        required: true,
    },
});

// State
const searchQuery = ref<string>('');

// Computed
const filteredMessages = computed(() => {
    if (!searchQuery.value) {
        return props.messages;
    }

    const query = searchQuery.value.toLowerCase();
    return props.messages.filter(msg => msg.content.toLowerCase().includes(query) || msg.agent.agent_id.toLowerCase().includes(query));
});

const participantNames = computed(() => {
    return props.conversation.participants.map(p => p.agent_id).join(', ');
});

const breadcrumbs = computed(() => [
    { title: 'Conversations', href: route('conversations.index') },
    {
        title: props.conversation.title || participantNames.value,
        href: route('conversations.show', props.conversation.id),
    },
]);

// Methods
function formatTimestamp(dateString: string): string {
    const date = new Date(dateString);
    return date.toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
}

function formatFullTime(dateString: string): string {
    const date = new Date(dateString);
    return date.toLocaleString();
}

function getAgentColor(agentId: string): string {
    const colors = [
        'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
        'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
        'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
        'bg-pink-100 text-pink-800 dark:bg-pink-900 dark:text-pink-200',
    ];

    const hash = agentId.split('').reduce((acc, char) => {
        return char.charCodeAt(0) + ((acc << 5) - acc);
    }, 0);

    return colors[Math.abs(hash) % colors.length];
}
</script>

<template>
    <Head :title="conversation.title || `Conversation: ${participantNames}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col">
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
                <div class="min-w-0 flex-1">
                    <div class="mb-2 flex items-center gap-3">
                        <Link
                            :href="route('conversations.index')"
                            class="text-gray-400 transition-colors hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>
                        <h1 class="truncate text-2xl font-bold text-gray-900 dark:text-gray-100">
                            {{ conversation.title || participantNames }}
                        </h1>
                    </div>

                    <!-- Participants -->
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-for="participant in conversation.participants"
                            :key="participant.agent_id"
                            :class="getAgentColor(participant.agent_id)"
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                        >
                            {{ participant.agent_id }}
                        </span>
                    </div>
                </div>

                <!-- Search -->
                <div class="ml-4 flex-shrink-0">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search messages..."
                        class="rounded-lg border-gray-300 px-4 py-2 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 dark:placeholder-gray-400"
                    />
                </div>
            </div>

            <!-- Messages -->
            <div class="flex-1 overflow-y-auto bg-gray-50 p-6 dark:bg-gray-900">
                <div v-if="filteredMessages.length > 0" class="space-y-4">
                    <div v-for="message in filteredMessages" :key="message.id" class="flex gap-4">
                        <!-- Agent Avatar -->
                        <div class="flex-shrink-0">
                            <div
                                :class="getAgentColor(message.agent.agent_id)"
                                class="flex h-10 w-10 items-center justify-center rounded-full font-semibold"
                            >
                                {{ message.agent.agent_id.charAt(0).toUpperCase() }}
                            </div>
                        </div>

                        <!-- Message Content -->
                        <div class="min-w-0 flex-1">
                            <div class="mb-1 flex items-baseline gap-2">
                                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                    {{ message.agent.agent_id }}
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400" :title="formatFullTime(message.created_at)">
                                    {{ formatTimestamp(message.created_at) }}
                                </span>
                            </div>
                            <div
                                class="rounded-lg bg-white p-4 text-sm whitespace-pre-wrap text-gray-800 shadow-sm dark:bg-gray-800 dark:text-gray-200"
                            >
                                {{ message.content }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else-if="searchQuery" class="flex h-full items-center justify-center">
                    <div class="text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">No messages found</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Try a different search term</p>
                    </div>
                </div>

                <div v-else class="flex h-full items-center justify-center">
                    <div class="text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"
                            />
                        </svg>
                        <h3 class="mt-2 text-sm font-semibold text-gray-900 dark:text-gray-100">No messages yet</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">This conversation hasn't started yet</p>
                    </div>
                </div>
            </div>

            <!-- Stats Footer -->
            <div class="border-t border-gray-200 bg-white px-6 py-3 dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600 dark:text-gray-400"> {{ messages.length }} total message{{ messages.length !== 1 ? 's' : '' }} </span>
                    <span v-if="searchQuery" class="text-gray-600 dark:text-gray-400"> Showing {{ filteredMessages.length }} filtered </span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Additional styles if needed */
</style>
