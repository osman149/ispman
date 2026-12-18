# Running the agent on Windows

1. Install XAMPP (or any PHP 8.x) and note the path to `php.exe`, e.g. `C:\xampp\php\php.exe`. In `php.ini` make sure `extension=openssl` and `extension=mbstring` are enabled.
2. Copy the `agent` folder to `C:\bol-agent`, create `agent.json` from `agent.example.json`, then test: `C:\xampp\php\php.exe C:\bol-agent\bol-agent.php --test`
3. **Service with NSSM** (https://nssm.cc, recommended):
   ```
   nssm install BOLAgent "C:\xampp\php\php.exe" "C:\bol-agent\bol-agent.php --config=C:\bol-agent\agent.json"
   nssm set BOLAgent AppDirectory C:\bol-agent
   nssm set BOLAgent Start SERVICE_AUTO_START
   nssm set BOLAgent AppStdout C:\bol-agent\service.log
   nssm start BOLAgent
   ```
4. **Without NSSM:** Task Scheduler, trigger "At startup", action `php.exe bol-agent.php --config=agent.json`, "Run whether user is logged on or not", restart on failure every 1 minute.
5. Restrict `agent.json` to the service account (right-click -> Properties -> Security).
