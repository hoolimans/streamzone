// The TypeScript shapes for all MovieNight props. If Laravel starts sending a new field on a page, add it here so the Vue pages stay type-safe (this file is the contract between backend and frontend).

export type MovieStatus = 'processing' | 'ready' | 'failed';

export type MovieVisibility = 'public' | 'private';

export type MovieSummary = {
    id: number;
    title: string;
    slug: string;
    synopsis: string | null;
    poster_path: string | null;
    duration_seconds: number | null;
    year: number | null;
    genre: string | null;
    preview_url?: string | null;
};

export type MovieDetail = MovieSummary & {
    status: MovieStatus;
    visibility: MovieVisibility;
    owner: { id: number; name: string } | null;
};

export type RoomKind = 'party' | 'personal';

export type RoomStatus = 'waiting' | 'playing' | 'ended';

export type RoomRole = 'host' | 'guest';

export type RoomMemberSummary = {
    id: number;
    name: string;
    role: RoomRole;
};

export type RoomMessage = {
    id: number;
    body: string;
    user: { id: number; name: string };
    created_at: string | null;
};

export type RoomSummary = {
    code: string;
    name: string | null;
    kind: RoomKind;
    status: RoomStatus;
    is_playing: boolean;
    position_seconds: number;
    state_updated_at: string | null;
    host: { id: number; name: string };
};

export type AdminMovieRow = {
    id: number;
    title: string;
    slug: string;
    visibility: MovieVisibility;
    status: MovieStatus;
    owner: string | null;
    created_at: string | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
};
