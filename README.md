# City Transit & Fleet Maintenance Hub — Phase 4

CS 4347.007 · Group 8

PHP + HTML frontend on top of the Phase 3 MySQL schema (`city_transit_hub`).
Forms create / read / update / delete rows in MySQL. Search, history, and report
pages run live queries (including the reporting views in `database/views.sql`).

## Quick start

Requirements: Docker Desktop, Node.js 20+.

```bash
cp .env.example .env          # optional; defaults match docker-compose
npm install
npm run app:up               # MySQL on :3307 + PHP Apache on :8080
npm run db:setup             # create tables, load CSV mock data, create views + app user
```

Open **http://localhost:8080**

Reset mock data anytime with `npm run db:setup`.

Stop containers with `npm run app:down`.

## What’s included

| Page | CRUD / queries |
| --- | --- |
| Home | Live counts, upcoming trips, urgent work orders |
| Vehicles | Create / update / delete + roster table |
| Trips | Create / update / delete + conflict checks |
| Maintenance | Create / update / delete + optional vehicle status sync |
| Vehicle Search | Filter by type / status (shows SQL) |
| Maintenance History | Work orders for a vehicle ID |
| Reports | Repair cost, driver workload, route utilization |

## Project layout

```
database/     MySQL schema, CSV mock data, reporting views
backend/      PHP server code (DB helpers + form action handlers)
frontend/     Browser-facing pages, CSS, JS
scripts/      db setup helper
docker-compose.yml   MySQL (:3307) + PHP/Apache (:8080)
```

- **frontend** = what you see (HTML forms/tables + CSS/JS)
- **backend** = PHP that talks to MySQL (`includes/` + `actions/`)
- **database** = schema + seed data

Forms post to `/actions/...`, which Apache maps to `backend/actions/`.

## Suggested demo flow

1. Home — show “MySQL connected” and live counts.
2. Vehicles — empty submit (browser validation), duplicate serial `BUS-2020-104`, then add a valid vehicle. Edit mileage. Try deleting vehicle `#101` (blocked by FK references), then delete the new one.
3. Trips — arrival before departure; schedule on vehicle `#103` (under maintenance); then a valid trip. Edit / delete.
4. Maintenance — open a work order with “update vehicle status” checked; mark Completed with a cost.
5. Vehicle Search (`Under Maintenance`) and Maintenance History (`101`).
6. Reports — show aggregates from views.
7. `npm run db:setup` to reset.
