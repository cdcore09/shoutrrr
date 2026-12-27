export const origin = "https://social.corderocore.com";
export const interactiveMs = 600_000;
export const maintenanceMs = 115_000;

// Passport has validated the redirect URI before rendering this consent page.
// Chrome checks form-action again when the approval POST redirects to Codex.
export function consentResponse(request: Request, response: Response) {
	const url = new URL(request.url);
	if (
		request.method !== "GET" ||
		url.pathname !== "/oauth/authorize" ||
		response.status !== 200 ||
		!response.headers.get("content-type")?.startsWith("text/html")
	) {
		return response;
	}
	const redirects = url.searchParams.getAll("redirect_uri");
	const callback = redirects.length === 1 ? URL.parse(redirects[0]) : null;
	const policy = response.headers.get("content-security-policy");
	if (
		!policy ||
		!callback ||
		callback.protocol !== "http:" ||
		callback.hostname !== "127.0.0.1" ||
		Number(callback.port) < 1024 ||
		callback.username ||
		callback.password ||
		!/^\/callback(?:\/[a-zA-Z0-9_-]+)?$/.test(callback.pathname)
	) {
		return response;
	}
	const result = new Response(response.body, response);
	result.headers.set(
		"content-security-policy",
		policy.replace(/\bform-action\b[^;]*/, (directive) => directive + " " + callback.origin),
	);
	result.headers.set("cache-control", "private, no-store");
	return result;
}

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
