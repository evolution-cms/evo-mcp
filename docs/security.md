# Security

## Security Notes
- Keep secrets in `.env` or `core/custom/config/*`.
- Audit logs must redact tokens/secrets.
- Use tool denylist and server allowlist for production hardening.

## Security Defaults
- deny-by-default for manager/API without explicit access.
- `security.enable_write_tools=false` by default.
- sensitive key redaction in logs is mandatory.
- API scope checks (`mcp:read|call|admin`) are required in Gate B+.
- `depth/limit/payload` limits should stay enabled.

Security release checklist: `SECURITY_CHECKLIST.md`.
Threat model: `THREAT_MODEL.md`.
Architecture freeze: `ARCHITECTURE_FREEZE_CHECKLIST.md`.

[![Rate limit and the audit log](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/20-rate-limit-audit-log.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/20-rate-limit-audit-log.mp4)
