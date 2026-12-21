<script setup lang="ts">
// Friends page — functional first version built on the backend endpoints
// (FriendController@index / FriendRequestController). The frontend team can
// polish this UI later (that's ticket #12).
import { Head, router } from '@inertiajs/vue3';
import { Check, Search, UserMinus, UserPlus, X } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type {
    FriendRequestSummary,
    FriendSummary,
    UserSearchResult,
} from '@/types';

const props = defineProps<{
    friends: FriendSummary[];
    incomingRequests: FriendRequestSummary[];
    outgoingRequests: FriendRequestSummary[];
    search: string;
    searchResults: UserSearchResult[];
}>();

const searchTerm = ref(props.search);

function runSearch(): void {
    router.get(
        '/friends',
        { search: searchTerm.value.trim() || undefined },
        { preserveState: true, replace: true },
    );
}

function sendRequest(userId: number): void {
    router.post(
        '/friends/requests',
        { user_id: userId },
        { preserveScroll: true },
    );
}

function respond(requestId: number, action: 'accept' | 'decline'): void {
    router.post(
        `/friends/requests/${requestId}/${action}`,
        {},
        { preserveScroll: true },
    );
}

function cancelRequest(requestId: number): void {
    router.delete(`/friends/requests/${requestId}`, { preserveScroll: true });
}

function removeFriend(userId: number): void {
    router.delete(`/friends/${userId}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Friends" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <Heading
            title="Friends"
            description="Find people, send friend requests and manage your friends list."
        />

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Find people</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
                <form class="flex flex-wrap gap-2" @submit.prevent="runSearch">
                    <Input
                        v-model="searchTerm"
                        placeholder="Search by name or email…"
                        class="max-w-sm"
                        aria-label="Search people"
                    />
                    <Button type="submit" variant="secondary">
                        <Search class="size-4" /> Search
                    </Button>
                </form>

                <p
                    v-if="search && searchResults.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    No people found for “{{ search }}”.
                </p>

                <ul v-else-if="searchResults.length > 0" class="divide-y">
                    <li
                        v-for="result in searchResults"
                        :key="result.id"
                        class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm"
                    >
                        <div>
                            <p class="font-medium">{{ result.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ result.email }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <Badge
                                v-if="result.status === 'friends'"
                                variant="secondary"
                            >
                                Friends
                            </Badge>
                            <Badge
                                v-else-if="result.status === 'request_sent'"
                                variant="outline"
                            >
                                Request sent
                            </Badge>
                            <Badge
                                v-else-if="result.status === 'request_received'"
                                variant="outline"
                            >
                                Wants to be friends
                            </Badge>
                            <Button
                                v-if="result.status === 'none'"
                                size="sm"
                                @click="sendRequest(result.id)"
                            >
                                <UserPlus class="size-4" /> Add friend
                            </Button>
                        </div>
                    </li>
                </ul>
            </CardContent>
        </Card>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">
                        Friend requests ({{ incomingRequests.length }})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p
                        v-if="incomingRequests.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No incoming friend requests.
                    </p>
                    <ul v-else class="space-y-2 text-sm">
                        <li
                            v-for="request in incomingRequests"
                            :key="request.id"
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span class="font-medium">{{
                                request.user.name
                            }}</span>
                            <span class="flex gap-2">
                                <Button
                                    size="sm"
                                    @click="respond(request.id, 'accept')"
                                >
                                    <Check class="size-4" /> Accept
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    @click="respond(request.id, 'decline')"
                                >
                                    <X class="size-4" /> Decline
                                </Button>
                            </span>
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">
                        Sent requests ({{ outgoingRequests.length }})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p
                        v-if="outgoingRequests.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        You haven't sent any friend requests.
                    </p>
                    <ul v-else class="space-y-2 text-sm">
                        <li
                            v-for="request in outgoingRequests"
                            :key="request.id"
                            class="flex items-center justify-between gap-2"
                        >
                            <span>{{ request.user.name }}</span>
                            <Button
                                size="sm"
                                variant="ghost"
                                @click="cancelRequest(request.id)"
                            >
                                Cancel
                            </Button>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">
                    My friends ({{ friends.length }})
                </CardTitle>
            </CardHeader>
            <CardContent>
                <p
                    v-if="friends.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    You don't have any friends yet — search for someone above.
                </p>
                <ul v-else class="grid gap-2 sm:grid-cols-2">
                    <li
                        v-for="friend in friends"
                        :key="friend.id"
                        class="flex items-center justify-between gap-2 rounded-lg border p-3 text-sm"
                    >
                        <div>
                            <p class="font-medium">{{ friend.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ friend.email }}
                            </p>
                        </div>
                        <Button
                            size="sm"
                            variant="ghost"
                            @click="removeFriend(friend.id)"
                        >
                            <UserMinus class="size-4" /> Remove
                        </Button>
                    </li>
                </ul>
            </CardContent>
        </Card>
    </div>
</template>
