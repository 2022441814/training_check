# Training Check REST API v1 (Bruno collection)

Import this folder into [Bruno](https://www.usebruno.com/) (Collection → Open Collection)
or into Hoppscotch (Import → Bruno collection) to exercise every endpoint.

## Setup

1. Start the application: `php artisan serve`
2. Select the **Local** environment (`api/v1` base URL `http://127.0.0.1:8000`).
3. Set `email` / `password` to a demo account (default `coordinator@example.com` / `password`).
4. Run **Auth → Login**. The post-response script stores the Sanctum token in `token`,
   so every following request is already authenticated.

## Coverage

| Folder | Endpoints |
| --- | --- |
| Auth | `POST /auth/login`, `GET /auth/me`, `POST /auth/logout` |
| Trainings | list / create / read / update / delete, participants, enrolment |
| Participants | list, create |
| Links | list, create, delete |

`trainingId`, `participantId` and `linkId` are captured automatically from the
create responses and can also be filled in manually in the environment.

Notes:
- A full training returns `409` with `{"error": "training_full"}` on enrolment; the
  UI shows the same seat check.
- Individual (no-organization) accounts use the same endpoints: records they
  create are returned with `"organization": null`.
