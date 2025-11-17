# BlackCat AI Services

Stage 1 přináší plnohodnotný embedding store, který dokáže projít dokumentaci, vytvořit embeddingy, zapsat je do úložiště a připravit orchestraci pro refreshe. Repo tak propojuje `blackcat-config`, `blackcat-database`, `blackcat-auth`, `blackcat-crypto`, `blackcat-messaging` i `blackcat-orchestrator`.

## Co je součástí Stage 1
- **Konfigurace** – `config/example.ai.php` načítá profily z `blackcat-config`, podporuje `${env:}`/`${file:}` placeholders a sdílí nastavení pro storage, orchestrator i messaging.
- **CLI** – `bin/ai` nabízí příkazy `embeddings:build/list/show`, `health:run`, `workflow:dispatch` a respektuje proměnnou `BLACKCAT_AI_CONFIG`.
- **Embedding pipeline** – `src/Embedding/*` a `src/Runtime/EmbeddingManager.php` generují podpisované embeddingy, synchronizují DB manifesty a publikují události.
- **Telemetry & Security** – Prometheus metriky (`var/metrics.prom`), HMAC podpisy (`SignatureManager`), health check (`HealthReporter`) a kontrola centrálních repozitářů.
- **Docs & Tests** – aktualizovaný `docs/ROADMAP.md` a `tests/SmokeTest.php` validující build + workflow dispatch.

## Rychlý start
```bash
export BLACKCAT_DATABASE_DSN=pgsql://localhost/blackcat_ai_dev
export BLACKCAT_AI_SIGNING_KEY=dev-signing-key
php bin/ai config/example.ai.php embeddings:build docs stage1
php bin/ai config/example.ai.php embeddings:list
php bin/ai config/example.ai.php health:run
php bin/ai config/example.ai.php workflow:dispatch refresh-docs
```
Výstupy se ukládají do `var/` (embeddings, messaging logy, workflow manifesty). Telemetry se zapisují do `var/metrics.prom` a lze je dále scrapeovat přes `blackcat-observability`.

## Testy
Spusť smoke test, který Exerciseuje config, build pipeline, telemetry i orchestraci:
```bash
php tests/SmokeTest.php
```

## Další kroky (Stage 2)
- Postavit inference runtime (OpenAI / lokální LLM proxy) s guardrails a audit logy.
- Přidat HTTP endpoints (`/v1/embeddings/search`) a token gating přes `blackcat-auth`.
- Rozšířit CLI o `ai:embed` a napojení na `blackcat-agent` workflows.
