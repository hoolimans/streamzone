// TypeScript shapes for the Friends page props (see FriendController@index).

export type FriendSummary = {
    id: number;
    name: string;
    email: string;
    friends_since: string | null;
};

export type FriendRequestSummary = {
    id: number;
    user: { id: number; name: string; email: string };
    created_at: string | null;
};

export type UserSearchStatus =
    | 'none'
    | 'request_sent'
    | 'request_received'
    | 'friends';

export type UserSearchResult = {
    id: number;
    name: string;
    email: string;
    status: UserSearchStatus;
};
