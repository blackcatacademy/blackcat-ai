# BlackCat AI – Roadmap

## Stage 1 – Embeddings store ✅
- Konfigurovatelné profily (`config/example.ai.php`) napojené na `blackcat-config`.
- CLI `bin/ai` pro build/list/show, health check a workflow dispatch.
- Telemetry + podpisy (Prometheus soubor, `SignatureManager`, health reporter, dependency checky).
- Integrace na `blackcat-database` (manifest SQL), `blackcat-messaging` (NDJSON události) a `blackcat-orchestrator` (workflow manifests).
- Smoke test `tests/SmokeTest.php` validující pipeline.

## Stage 2 – Inference service
- Expose GPT endpoints s guardrails a audit logy do `blackcat-observability`.
- CLI/HTTP `ai:embed` + streaming odpovědi pro `blackcat-agent`.

## Stage 3 – Agents
- Hostovat agent workflows, které využijí `blackcat-agent` shopping listy a orchestrátor scénáře.

## Stage 4 – ML features
- Napojení na `blackcat-data` feature store pro personalizované odpovědi + A/B telemetry.
