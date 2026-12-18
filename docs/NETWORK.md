# Network automation (Phase 3)

## Flow
1. Something changes in the portal (customer created/activated/suspended/disconnected, package speed, password, username, router).
2. `NetworkSyncService` decides **whether** to queue work. Nothing automatic happens unless **all** hold:
   global switch *Settings → Allow automatic network operations* + router switch + a passed *connection test* + active agent.
   Otherwise the connection stays `pending` ("waiting to sync") and an operator can press **Sync pending now**.
3. A job row is written to `network_jobs` (idempotent, one open job per connection).
4. The agent polls; the server **leases** jobs (`lease_token`, 2-minute visibility timeout) and builds the **desired state** at that moment
   (`ConnectionSpec`: enabled / disabled / absent + profile + rate-limit + credentials), so stale data can never be applied.
5. The agent applies it to the router and reports back. Server marks the connection `synced` **only if its spec hash is unchanged**
   since the lease; a change made meanwhile leaves it `pending` and a new job is queued immediately.
6. Failures: retry with back-off 30s, 60s, 2m, 4m… up to 5 attempts, then **dead-letter** (connection `failed`, notification to staff, *Retry* button).
   Wrong router credentials and agent.json mistakes are permanent (no retry storm against the router).

## What the agent changes on a router
| Portal event | Router action |
|---|---|
| New/activated customer | create PPP profile if missing, create/update `/ppp/secret` (service pppoe, profile, optional static `remote-address`, comment `BOL <id> <name>`) |
| Suspended (manual or non-payment) | secret `disabled=yes` **and** active session removed |
| Reactivated | secret enabled |
| Package speed/profile edited | profile `rate-limit` updated, then each active subscriber's session dropped (staggered ~10/s) so the new speed applies |
| Disconnected / deleted | secret removed, session removed |
| Username or router changed | **old** secret removed (no orphans), new one created |
| Hotspot packages | same logic on `/ip/hotspot/user`, `/ip/hotspot/user/profile`, `/ip/hotspot/active` |
Rate-limit strings are RouterOS-style `upload/download` (e.g. `10240k/10240k`), with burst fields if the package defines them.

## Monitoring
* Every `health_interval` (default 60 s) the agent sends CPU, free RAM, uptime, temperature and the **full list of live sessions**.
  The server keeps live sessions in `active_sessions`, moves ended ones to `session_history`, and keeps `router_health_logs` (charted on the router page).
* A router that stops reporting for 5 minutes (agent down **or** router unreachable) turns *offline* with one notification; recovery sends one "back online".
* *Network operations* page: queue, failures, per-router status. *Live sessions* page: search, **Disconnect**.
* Cron `bin/network.php` every minute: reclaims timed-out leases, queues pending syncs (only where automatic ops are allowed), marks silent routers offline, purges old rows (health 14 d, sessions 90 d, finished jobs 30 d; configurable in `settings`).

## Agent API (HTTPS only, token auth, stateless)
`X-BOL-Token: bolagent_<prefix>_<secret>` (or `Authorization: Bearer`). Tokens are random, shown once, stored as SHA-256; optional IP/CIDR allow-list;
20 failed attempts per IP in 15 minutes → 429. Endpoints: `GET /api/agent/ping`, `POST /api/agent/poll`, `POST /api/agent/jobs/{id}/result`, `POST /api/agent/health`.
A result is accepted once per lease token; replays are idempotent; a different agent cannot report someone else's job.
On cPanel the root `.htaccess` keeps the `Authorization` header; the agent also sends `X-BOL-Token` which is never stripped.

## Go-live checklist (do it in this order)
1. Server on **HTTPS**; Settings → System check all green. Register agent, copy token.
2. Prepare ONE router (lab router if possible) as in `agent/README.md`; `php bol-agent.php --test` passes.
3. Portal → router → **Queue connection test** → succeeds (status Online, RouterOS version filled).
4. Router → **Sync profiles**; verify on the router that profiles/rates are what you expect.
5. With automatic operations still **off**, create one test customer, press **Sync pending now**, check the PPP secret, connect a test client.
6. Suspend and reactivate the test customer; confirm the session drops and the user can reconnect.
7. Only now enable the router's *Automatic operations*, then the global switch. Import/convert existing customers in small batches.

## Not included (by design, for now)
* **Walled garden / "please pay" page** for suspended users: suspension disables the PPPoE secret, so the customer cannot connect at all.
* Traffic/usage accounting (RADIUS-style); only live-session snapshots are stored.
* Importing existing secrets from a router into the portal.
* Automatic disabling of the router's own `/ip service` ports - the agent never changes router services, only PPP/Hotspot users and profiles.

## Tests
* `php tests/agent_unit.php` - RouterOS wire protocol (both login styles, 2 MB words, traps, reconnect), Hotspot, collector (no DB needed).
* `php tests/agent_e2e.php HOST DB_test USER PASS` - real web server + real agent process + simulated router: 69 assertions (API security, test gate, provisioning, suspend/reactivate, speed change, rename, outages, retry/dead-letter, leases, sessions, credentials modes).
  The simulator (`tests/tools/fake_routeros.php`) is written independently of the client but is still **my model of RouterOS**: always run the go-live checklist on real hardware before trusting it.
