# Architecture
* [How the on-demand Shoutrrr deployment works](cloudflare-runtime.md) - One Worker routes browser and MCP traffic to the same Laravel container and keeps durable data outside its filesystem.
* [When the container wakes and scheduled posts run](wake-and-publish.md) - Interactive traffic extends the idle window to ten minutes, while cron and Durable Object alarms wake the app for background work.
* [Private R2 storage for persistent media](media-storage.md) - The S3-compatible Laravel disk uses a bucket-scoped key, restricted browser origins and automatic cleanup of temporary uploads.
