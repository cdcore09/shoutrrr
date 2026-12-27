import { env, exports } from "cloudflare:workers";
import { expect, it } from "vite-plus/test";
import { consentResponse, forwardRequest, nextAlarm, origin } from "../src/lifecycle.ts";

const consentRequest = (path: string, redirect: string) =>
	new Request(origin + path + "?" + new URLSearchParams({ redirect_uri: redirect }));

it("permits only the current Codex callback port on the consent page", () => {
	const policy = "default-src 'self'; form-action 'self' https:; object-src 'none'";
	const reply = new Response("consent", {
		headers: { "content-type": "text/html", "content-security-policy": policy },
	});
	const callback = "http://127.0.0.1:54321/callback/example";
	for (const invalid of [
		"http://example.com:54321/callback",
		"http://127.0.0.1:54321/admin",
		"http://127.0.0.1:80/callback",
	]) {
		expect(consentResponse(consentRequest("/oauth/authorize", invalid), reply)).toBe(reply);
	}
	expect(consentResponse(consentRequest("/login", callback), reply)).toBe(reply);
	expect(
		consentResponse(consentRequest("/oauth/authorize", callback), reply).headers.get(
			"content-security-policy",
		),
	).toBe(
		"default-src 'self'; form-action 'self' https: http://127.0.0.1:54321; object-src 'none'",
	);
});

it("wakes before scheduled posts and revisits overdue jobs without spinning", () => {
	expect(nextAlarm(0, 600_000)).toBe(555_000);
	expect(nextAlarm(100_000, 50_000)).toBe(145_000);
	expect(nextAlarm(0, null)).toBe(Infinity);
});
it("forwards the MCP path, auth and public origin while dropping spoofed proxy headers", () => {
	const req = forwardRequest(
		new Request(origin + "/mcp?client=codex", {
			method: "POST",
			headers: {
				authorization: "Bearer test",
				forwarded: "host=wrong.example",
				"x-forwarded-host": "wrong.example",
				"cf-connecting-ip": "192.0.2.2",
			},
		}),
	);
	expect(req.url).toBe("http://container/mcp?client=codex");
	expect(req.headers.get("authorization")).toBe("Bearer test");
	expect(req.headers.get("forwarded")).toBeNull();
	expect(req.headers.get("x-forwarded-host")).toBe("social.corderocore.com");
	expect(req.headers.get("x-forwarded-proto")).toBe("https");
	expect(req.headers.get("x-forwarded-for")).toBe("192.0.2.2");
});

it("keeps registration private until the owner claims it", async () => {
	const response = await exports.default.fetch(origin + "/register");
	expect(response.status).toBe(403);
	expect(response.headers.get("cache-control")).toBe("no-store");
});
it("rejects unrelated hosts and invalid setup keys", async () => {
	const alternate = await exports.default.fetch("https://example.com/login");
	expect(alternate.status).toBe(404);
	const rejected = await exports.default.fetch(origin + "/_setup", {
		method: "POST",
		body: new URLSearchParams({ key: "wrong" }),
	});
	expect(rejected.status).toBe(403);
	expect(rejected.headers.has("set-cookie")).toBe(false);
});

it.runIf(Boolean(env.SETUP_KEY) && env.APP_ENV_JSON?.includes('"DB_CONNECTION":"sqlite"'))(
	"starts an isolated app on demand and routes an authorized setup session",
	async () => {
		const setup = await exports.default.fetch(origin + "/_setup", {
			method: "POST",
			body: new URLSearchParams({ key: env.SETUP_KEY }),
			redirect: "manual",
		});
		expect(setup.status).toBe(303);
		const cookie = setup.headers.get("set-cookie")?.split(";")[0] ?? "";
		expect(cookie.length).toBeGreaterThan(20);
		for (const endpoint of [
			"/up",
			"/register",
			"/.well-known/oauth-authorization-server",
			"/mcp",
		]) {
			const response = await exports.default.fetch(origin + endpoint, {
				headers: { cookie, accept: "text/html" },
				redirect: "manual",
			});
			expect(response.status, endpoint).toBe(200);
			await response.body?.cancel();
		}
		const maintenance = await env.APP.getByName("main").fetch("https://internal.invalid/tick");
		expect(maintenance.status).toBe(204);
	},
	90_000,
);
