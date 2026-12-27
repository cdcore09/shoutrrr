export const origin = "https://social.corderocore.com";
export const interactiveMs = 600_000;
export const maintenanceMs = 115_000;

// Wake before the scheduler tick. Recheck while jobs are being processed.
export function nextAlarm(now: number, due: number | null) {
	return due === null ? Infinity : Math.max(now + 45_000, due - 45_000);
}
export function forwardRequest(request: Request) {
	const url = new URL(request.url);
	url.protocol = "http:";
	url.host = "container";
	const outgoing = new Request(url, request);
	for (const key of [
		"host",
		"forwarded",
		"x-forwarded-for",
		"x-forwarded-prefix",
		"x-forwarded-host",
		"x-forwarded-proto",
		"x-forwarded-port",
	]) {
		outgoing.headers.delete(key);
	}
	outgoing.headers.set("x-forwarded-proto", "https");
	outgoing.headers.set("x-forwarded-port", "443");
	outgoing.headers.set("x-forwarded-host", new URL(origin).host);
	const ip = request.headers.get("cf-connecting-ip");
	if (ip) {
		outgoing.headers.set("x-forwarded-for", ip);
	}
	return outgoing;
}
