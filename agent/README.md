# BOL Network Agent

The agent runs **inside your network** (an office PC, a small server or a Raspberry Pi) next to your MikroTik routers.
It only makes **outbound HTTPS** calls to your BOL server. Nothing on the internet ever connects to your routers, and router
passwords stay in `agent.json` on this machine (unless you explicitly choose "stored encrypted" for a router in the portal).

```
 BOL server (cPanel)  <--- HTTPS poll / results / health ---  BOL Network Agent  --- RouterOS API (LAN) --->  MikroTik routers
```

## 1. Requirements
PHP 8.0+ CLI with `openssl`, `json`, `mbstring` (Windows: XAMPP's `php.exe` is fine; Linux: `apt install php-cli`). No Composer, no other libraries.

## 2. Register the agent in the portal
*Network → Agents → Register agent.* Copy the token that is shown **once** (it looks like `bolagent_1a2b3c4d_...`).
Optionally restrict it to your office's public IP in "Allowed IPs". Then edit each router and choose this agent.

## 3. Prepare each MikroTik (once)
Replace `10.0.0.5` with the agent machine's LAN address and choose a strong password:
```
/user group add name=bol-agent policy=read,write,api,ppp,test,!local,!telnet,!ssh,!ftp,!reboot,!winbox,!password,!web,!sniff,!sensitive,!romon
/user add name=bol-agent group=bol-agent password="LONG-RANDOM-PASSWORD" address=10.0.0.5/32
/ip service set api address=10.0.0.5/32 disabled=no
/ip service set api-ssl address=10.0.0.5/32      ;# optional: use a certificate and set "ssl": true below
/ip service set telnet,ftp,www disabled=yes       ;# hardening, if not already done
```
Policies can differ slightly between RouterOS versions; the `--test` command below tells you what works. The agent works with
RouterOS 6 and 7 (both API login styles). If you add `sensitive` it can compare passwords, otherwise it simply re-sets them (harmless).
Make sure the address pools your packages name (e.g. `pool-home`) exist on the router, and that PPPoE server profiles use `local-address`
(set it once under `profile_defaults` in `agent.json`, it is applied only when the agent *creates* a profile).

## 4. Configure
Copy `agent.example.json` to `agent.json` and fill in `server_url`, `token` and each router (keys are the router IDs shown in the portal URL `/routers/ID`).
```
chmod 600 agent.json          # Linux. On Windows keep the folder readable only by the service account.
```
| Option | Meaning |
|---|---|
| `routers.<id>.ssl`, `verify_peer`, `tls_fingerprint_sha256` | Use `api-ssl`. With a self-signed certificate pin its SHA-256 fingerprint instead of trusting blindly. |
| `routers.<id>.profile_defaults` | Extra PPP-profile fields applied when a profile is first created (`local-address`, `dns-server`...). |
| `ca_file` | Custom CA bundle for your server's certificate (normally not needed). |
| `only_listed_routers` | `true` = serve only routers present in this file; default serves every router assigned to this agent. |
| `allow_insecure_http` | **Testing only.** The agent refuses plain HTTP otherwise. |

## 5. Test, then run
```
php bol-agent.php --test          # logs in to the server and to every router, prints RouterOS versions
php bol-agent.php --once          # process queued jobs once, push a health report, exit
php bol-agent.php                 # run forever (poll every few seconds)
```
Then in the portal open the router and press **Queue connection test**. When it succeeds the router is "integration tested"; only then can
you enable *automatic operations* for it (router page) and globally (Settings).

## 6. Run as a service
* **Linux:** `deploy/bol-agent.service` (systemd) - edit paths/user, `systemctl enable --now bol-agent`.
* **Windows:** `deploy/windows.md` (NSSM or Task Scheduler).

## What the agent does
* Polls `POST /api/agent/poll`; the server leases jobs with a one-time lease token and a freshly built **desired state** (e.g. "secret `u123` enabled, profile `home-10`, rate `10M/10M`").
* Applies it idempotently (create/update PPP secret and profile, disable, kick live session, remove), then reports `POST /api/agent/jobs/ID/result`.
* Every `health_interval` seconds sends CPU, memory, uptime, temperature and the **authoritative list of live sessions**.
* On transport errors it backs off (5s...120s). A failed job is retried by the server with back-off and finally dead-lettered for an operator.
* Never logs passwords or the token.

## Troubleshooting
| Symptom | Likely cause |
|---|---|
| `Server rejected this agent (401)` | wrong/rotated token |
| `(403) IP not allowed` | "Allowed IPs" in the portal does not match your public IP |
| `(403) HTTPS is required` | `server_url` must be `https://` and the site must have a certificate |
| `Router login rejected` | wrong user/password, or the router's `/ip service` address list excludes this machine |
| `Router refused: input does not match any value of remote-address` | the package's *address pool* does not exist on that router |
| Job stuck "leased" | agent stopped mid-job; the lease expires (default 2 min) and the job is retried |
