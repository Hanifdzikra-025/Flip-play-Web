# FlipPlay API

Base URL: `http://127.0.0.1:8000/api`

Protected endpoints require `Authorization: Bearer <JWT>`. Login and registration return direct JSON objects; media endpoints return Laravel resource objects under `data`. Validation failures use HTTP `422` and include an `errors` object keyed by field.

| Method | Endpoint | Auth | Role | Description |
| --- | --- | --- | --- | --- |
| POST | `/auth/register` | No | Public | Register a regular user (`name`, `email`, `password`, `password_confirmation`). |
| POST | `/auth/login` | No | Public | Login; returns `token` and `user`. |
| GET | `/auth/me` | Bearer | Any authenticated user | Return the active user. |
| POST | `/auth/logout` | Bearer | Any authenticated user | Invalidate the active JWT. |
| GET | `/media` | No | Public | List catalog media; optional `search` query filters title. |
| GET | `/media/{id}` | No | Public | Show a media item and its collecting users. |
| GET | `/creator/studio/media` | Bearer | Creator | List media in Creator Studio. |
| POST | `/creator/studio/media` | Bearer | Creator | Create media; accepts the fields below and optional `thumbnail` file. |
| GET | `/creator/studio/media/{id}` | Bearer | Creator | Show a media item in Creator Studio. |
| PUT/PATCH | `/creator/studio/media/{id}` | Bearer | Creator | Update media fields and optionally replace its thumbnail. |
| DELETE | `/creator/studio/media/{id}` | Bearer | Creator | Delete media and its uploaded thumbnail; returns `204`. |
| GET | `/users` | Bearer | Any authenticated user | List users. |
| GET | `/users/{id}` | Bearer | Any authenticated user | Show a user and their collection. |
| GET | `/users/{id}/collection` | Bearer | Any authenticated user | List media in the selected user's collection. |
| POST | `/users/{id}/collection` | Bearer | Any authenticated user | Add a media item using `media_id`. |
| DELETE | `/users/{id}/collection/{mediaId}` | Bearer | Any authenticated user | Remove a media item from the selected user's collection. |

The Creator Studio create/update fields are:

| Field | Rules |
| --- | --- |
| `title` | Required on create; string, max 255, unique. |
| `type` | Required on create; one of `anime`, `drama`, `manga`, `novel`. |
| `genre` | Optional string, max 100. |
| `year` | Required on create; integer from 1 to 65535. |
| `episodes` | Optional integer from 1 to 65535. |
| `author` | Optional string, max 255. |
| `description` | Optional string. |
| `thumbnail` | Optional JPG, JPEG, PNG, or WEBP image, max 10 MB. |

For file upload, send `multipart/form-data` and do not manually set its `Content-Type` header. To update a media item with a file, submit as `POST` to the item URL and include `_method=PATCH` in the form data. Uploaded media responses include `thumbnail_path` and `thumbnail_url`.

## Example requests

Login:

```json
{
  "email": "creator@example.test",
  "password": "your-local-password"
}
```

Create media without a file:

```json
{
  "title": "Sample Story",
  "type": "anime",
  "genre": "Fantasy",
  "year": 2026,
  "episodes": 12,
  "description": "A local development example."
}
```

