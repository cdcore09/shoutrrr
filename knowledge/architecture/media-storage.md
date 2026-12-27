---
type: Architecture
title: Private R2 storage for persistent media
description: "The S3-compatible Laravel disk uses a bucket-scoped key, restricted browser origins and automatic cleanup of temporary uploads."
tags: [r2, s3, storage, cors, video]
generated: { by: "codex:gpt-6", at: "2026-12-27T21:31:14Z" }
status: stable
governance: context
code_refs: [config/filesystems.php, app/Support/FileStorage.php, .env.example]
---

Use a private R2 bucket. Configure `FILESYSTEM_DISK=s3`, the account's S3 endpoint, the dedicated bucket, region `auto` and path-style addressing. Keep the bucket's object read/write credentials in the application secret. Use a bucket-scoped object permission rather than the deployment credential. [R2 credential setup](https://developers.cloudflare.com/r2/api/tokens/) describes how API-created keys map to S3.

Allow browser PUT, GET and HEAD only from the configured HTTPS origin. Allow the required request headers and expose ETag so the editor can complete direct media operations. CORS limits browser origins. Object access still requires valid credentials or signed URLs. Changing the domain requires updating both CORS and the application origin.

Expire objects under `tmp/media/` after one day. Preserve the default seven-day multipart abort rule and exclude permanent media from temporary cleanup.

The deployment test used a disposable object with Laravel's S3 disk. A write, authenticated read, signed read and deletion all succeeded. Testing a complete video edit and publish remains a separate workflow.

# Related Concepts
- [Deploy and verify a fork revision](../facts/deployment-checklist.md): Includes the storage checks that should follow a deployment.
