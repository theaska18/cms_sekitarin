# Privacy & Data Protection — Sekitarin identity verification

Operational guide for the identity-verification feature (`sek_verification`,
`sek_identity`). This is an internal checklist, not legal advice; review with a
lawyer/DPO before launch in a regulated context.

## 1. Roles

| Role | Who |
| --- | --- |
| Data controller | Operator Sekitarin |
| Data processor | Hosting provider of `cms_sekitarin` (VPS/cloud) |
| DPO / privacy contact | `privacy@ckamal.com` (assign a named person) |

## 2. Data inventory (RoPA)

| Data | Storage | Purpose | Legal basis | Retention |
| --- | --- | --- | --- | --- |
| e-KTP photo, selfie holding e-KTP | `web/data/sekitar-media/<user>` (private) | Identity verification, anti-duplicate | Explicit consent | 90 days approved / 30 days rejected / 180 days pending, then purged |
| NIK | `sek_verification.nik_enc` (AES-256-GCM) | Review + duplicate check | Explicit consent | Deleted when documents are purged |
| NIK hash + masked NIK | `sek_verification`, `sek_identity` | 1 NIK = 1 user, audit | Explicit consent / legitimate anti-fraud | While account is active |
| Consent record | `sek_consent` scope `identity` | Proof of consent | Legal obligation | While account is active |
| Audit trail | `sek_verification_event` | Accountability | Legal obligation | While account is active |

Never use identity data for marketing, face-model training, or sharing with
other users.

## 3. Consent

- The app submits `consent: true` + `policy_version`; the API also writes a
  `sek_consent` row (scope `identity`, granted/revoked, device, timestamp).
- Consent is optional (verification is not required for basic chat/map use).
- Withdrawal: `DELETE /api/v1/me/verification` → removes identity, photos, NIK
  and badge, and records `granted = 0`.
- Policy text: `/privacy` (Indonesian governs, English summary).

## 4. Retention (automatic)

Run daily (already installed in the host crontab):

```bash
docker exec cms_sekitarin_app php /var/www/html/index.php sek_maintenance purge
```

The CMS verification list also runs the purge opportunistically. Deletion
removes the media rows, the files on disk, the encrypted NIK, and keeps
`nik_hash`, status and audit (`purged` event).

Purege windows live in `Sek_identity_model`:
`RETAIN_APPROVED_DAYS = 90`, `RETAIN_REJECTED_DAYS = 30`,
`RETAIN_PENDING_DAYS = 180`.

Backups: database backups under `database_backup/` may still contain deleted
rows until they age out. Keep `BACKUP_RETENTION` (default 30 days) documented
and encrypt backup storage at rest.

## 5. Access control

- Menu `sek_verification` + access codes `sek_verification_add`,
  `_update`, `_revoke`; grant only to reviewers.
- Documents are streamed by `Admin_verification::verification_media` with an
  authorised session; every open writes `media_viewed` to the audit trail.
- **MFA is required for admin accounts** (enable at the reverse proxy or add
  TOTP before public launch). Do not share admin accounts.
- Admins must not download/screenshot documents to personal devices.

## 6. Data-subject requests

- Access/correction: export the user's verification row + audit, or correct
  name/date in `sek_verification`.
- Deletion: use the app's “Withdraw consent & delete data” or CMS revoke
  (which purges documents).
- Account deletion must remove verification rows; foreign keys cascade from
  `sek_user`, media FKs are `ON DELETE SET NULL`.
- Respond within the deadline required by UU PDP and log the request.

## 7. Breach response (3×24 hours)

1. Contain: revoke tokens/admins, disable the affected endpoint, preserve logs.
2. Assess: what data, how many users, likelihood of harm.
3. Notify affected users and the authority within **3×24 hours** (UU PDP).
4. Remediate and document the incident (timeline, cause, actions).

Keep an incident contact list and a notification template.

## 8. DPIA (high-risk processing)

Biometric/identity documents are high risk. Minimum assessment:

- Necessity & proportionality: optional verification, minimal data, short
  retention.
- Risks: identity theft if leaked; misuse by admins; re-identification.
- Mitigations: private storage, encryption, least privilege, audit, retention,
  withdrawal, MFA.
- Residual risk: accepted by the controller; review annually or on change.

Record the DPIA in this folder when completed and name the DPO.

## 9. Children

The service is not intended for children below the legal age without parental
consent. Add an age gate if minors can register.

## 10. Hosting & processors

- Keep data in Indonesia where possible; document any cross-border transfer
  and safeguards.
- Sign a data-processing agreement with the hosting/backup provider.
- Encrypt disks/backups; restrict SSH; keep secrets out of the repo.

## 11. Security checklist before launch

- [x] NIK encrypted (AES-256-GCM), plaintext column unused.
- [x] Documents private + streamed only to owner/admin.
- [x] Audit every document view (`media_viewed`).
- [x] Consent record with policy version + device.
- [x] Withdrawal deletes photos + NIK + badge.
- [x] Automatic retention purge (cron).
- [x] Privacy policy page (`/privacy`).
- [ ] Admin MFA enabled (TOTP or proxy-level).
- [ ] DPIA signed and DPO named.
- [ ] Backup encryption + retention documented.
- [ ] DPA signed with hosting provider.
- [ ] Penetration test / access review.
