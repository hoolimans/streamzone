# MovieNight — Feature Spec

> Status: agreed direction, pre-implementation
> Last updated: 2026-12-17

## 1. Concept

MovieNight is a module inside StreamZone that lets people watch movies together while apart. Someone hosts a room and controls playback (play / pause / seek); everyone in the room stays in sync and can chat in real time.

## 2. Actors

| Actor                       | Description                                                                                                                     |
| --------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| **Admin**                   | Uploads and curates official movies (the public library), moderates user uploads                                                |
| **User**                    | Registered fan (Fortify auth). Browses library, starts/joins rooms, uploads a personal video, invites friends                   |
| **Host**                    | The user controlling a room's playback. For official movies: the room's creator. For personal uploads: the uploader (permanent) |
| **Guest member**            | Invited user in a room; watches in sync, can chat, cannot control playback                                                      |
| **Visitor (not logged in)** | Can see marketing/landing pages only; must register to join anything                                                            |

## 3. Two upload paths

### 3.1 Official uploads (admins)

- Uploaded by admins, stored as `movies.visibility = 'public'`, `owner_id = null`
- Appear in the public **Movie Library** (browse + detail page) for all logged-in users
- Any user can create a watch room for an official movie and invite friends

### 3.2 Personal uploads (users)

- Any logged-in user can upload their own video and gets **one personal room** (`watch_rooms.kind = 'personal'`) where they are permanent host
- `movies.visibility = 'private'`, `owner_id = uploader`
- **Not** listed in the library, not searchable
- Viewable **only** by people invited to / accepted into the owner's personal room
- Non-members requesting the movie, poster, stream or room receive **404** (do not confirm existence)
- **Ephemeral by design:** the upload lives only for the watch session, then everything is deleted (see 3.3)

### 3.3 Personal upload lifecycle (ephemeral)

1. **Upload** → `Movie` (`private`, `owner_id`) + `WatchRoom` (`kind = personal`) created; video stored in a private temp prefix
2. **Session active** → room `waiting` / `playing`; owner + accepted invitees can watch
3. **Session ends** when the host clicks _End session_, or the room has been empty / host absent for 30 minutes (scheduled sweep)
4. **Immediately on end:** room marked `ended`, presence channel receives `RoomEnded`, all invite links invalidated, all active stream URLs stop being renewed
5. **Queued cleanup job** deletes: video file, poster, movie row, room, members and invitations (hard delete)
    - A scheduled sweeper also purges any personal room that ended or went stale > 1 hour ago, as a safety net
6. The owner's upload count/quota is released once cleanup completes

There is no "keep for later", no library entry, and no way to replay a personal upload after the session has ended.

## 4. Core features

### 4.1 Movie library

- Grid of published official movies (poster, title, year, duration, genre)
- Movie detail page with synopsis and "Start a MovieNight" button
- Admin upload: video file + poster + metadata; async processing; status `processing → ready | failed`

### 4.2 Watch rooms

- Created with a unique short `code` (e.g. `NIGHT-7K2Q`) and shareable link
- Room page: video player, member list, chat sidebar, invite button
- States: `waiting → playing → ended`
- Invite methods:
    - Shareable link (anyone with the link must log in / register, then accept)
    - Direct invite to a friend (in-app notification)
- Invitations are token-based, can expire, and can be revoked by the host
- Removing a member or revoking an invite immediately prevents new stream URLs being issued

### 4.3 Synchronised playback

The host's player is the source of truth; the server stores and broadcasts room state.

`watch_rooms` playback columns:

| Column             | Meaning                                   |
| ------------------ | ----------------------------------------- |
| `is_playing`       | boolean                                   |
| `position_seconds` | playback position when state last changed |
| `state_updated_at` | server timestamp of the change            |

- Host control request: `POST /rooms/{code}/playback` `{ action: play|pause|seek, position }`
- Server verifies host (policy) → updates room → broadcasts `PlaybackChanged` on presence channel `room.{code}`
- Clients apply the event (play/pause + seek)
- Late joiners compute expected position: `is_playing ? position_seconds + (now − state_updated_at) : position_seconds`
- Drift correction: `< 0.5s` ignore; `0.5–2s` nudge `playbackRate`; `> 2s` hard seek
- Host heartbeat every ~5s keeps state fresh
- Host disconnect: grace period (~30s) → auto-pause; host role passes to longest-tenured member if host does not return
- Guests have no playback controls (UI shows a hint "only the host controls playback")

### 4.4 Room chat

- Real-time chat over the same presence channel (same infra as match comments later)

### 4.5 Video delivery

- **MVP:** MP4 (H.264 + AAC, `faststart`), served via short-lived signed URLs to authorised room members. HTML5 `<video>`
- **v1:** FFmpeg queued job → HLS renditions (1080p/720p/480p) + `hls.js`
- Storage: local non-public disk in dev → private Cloudflare R2 bucket in staging/production

## 5. Data model

```
movies           id, title, slug, synopsis, poster_path, duration_seconds, year, genre,
                 video_path, status ('processing'|'ready'|'failed'),
                 visibility ('public'|'private'),
                 owner_id (nullable FK users; null = official), uploaded_by, timestamps

watch_rooms      id, movie_id, host_id, code (unique), name,
                 kind ('party'|'personal'), status ('waiting'|'playing'|'ended'),
                 is_playing, position_seconds, state_updated_at, ended_at, timestamps

room_members     id, room_id, user_id, role ('host'|'guest'), joined_at, left_at, last_seen_at
                 unique(room_id, user_id)

room_invitations id, room_id, inviter_id, invitee_id (nullable), email (nullable),
                 token (unique), accepted_at, expires_at, timestamps
```

### Access rules (Laravel Policies)

| Action          | Rule                                                                                                |
| --------------- | --------------------------------------------------------------------------------------------------- |
| `view(movie)`   | `visibility = public` OR user is owner/host OR user is an active member of the private movie's room |
| `join(room)`    | valid invite token / direct invite, or already a member                                             |
| `control(room)` | user is the room's host (admins may also end rooms)                                                 |
| `stream(movie)` | same as `view(movie)` **and** active room membership; issues 5–10 min signed URL                    |
| `delete(movie)` | admin, or owner for personal uploads                                                                |

## 6. Constraints & safeguards

- **Upload limits:** personal uploads max 2 GB / 3 h, MP4 (H.264/AAC) for MVP, daily upload count limit per user
- **Rights confirmation:** uploader must tick "I own this content or have permission to share it"
- **Moderation:** admins can unpublish/delete any movie, disable a user's upload ability; report button on rooms; takedown process documented
- **Private storage:** private videos never under `public/`; served only through authorised signed URLs
- **Ephemeral cleanup:** personal uploads are deleted when their session ends (host ends session or 30 min idle), plus an hourly sweeper as a safety net — see 3.3
- **Crash safety:** if the app dies mid-session, the sweeper still purges stale personal rooms/files on next run

## 7. Realtime channels

- `presence-room.{code}`: `PlaybackChanged`, `MemberJoined`, `MemberLeft`, `RoomEnded`, chat messages

## 8. Build phases

| Phase | Deliverable                                                                                                                             |
| ----- | --------------------------------------------------------------------------------------------------------------------------------------- |
| 1     | Migrations + models (Movie, WatchRoom, RoomMember, RoomInvitation) + policies + factories                                               |
| 2     | Official library: admin upload (MP4), browse + detail pages                                                                             |
| 3     | Rooms: create/join by code, signed streaming, host-only controls persisted server-side                                                  |
| 4     | Reverb presence + `PlaybackChanged` broadcast + drift correction                                                                        |
| 5     | Personal uploads (ephemeral lifecycle + cleanup job + sweeper) + in-app friend invites + notifications + room chat + host-left handling |
| 6     | Moderation tools, FFmpeg → HLS, R2 storage, adaptive player                                                                             |
