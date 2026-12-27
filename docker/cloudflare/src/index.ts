import { DurableObject } from "cloudflare:workers";
import {
	consentResponse,
	forwardRequest,
	interactiveMs,
	maintenanceMs,
	nextAlarm,
	origin,
} from "./lifecycle.ts";

const port = 8080;
const setupCookie = "__Host-publisher-setup";
const inspectSchedule = String.raw`
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = $app->make('db');
$next = $db->table('posts')->where('status','scheduled')->min('scheduled_at');
$job = $db->table('jobs')->min('available_at');
echo json_encode([
    'owner' => $db->table('users')->where('instance_role','owner')->exists(),
    'post' => $next === null ? null : strtotime($next) * 1000,
    'job' => $job === null ? null : $job * 1000,
]);
`;

export class Publisher extends DurableObject<Env> {
	private starting?: Promise<void>;
	private get runtime() {
		const container = this.ctx.container;
		if (!container) {
			throw new Error("Container binding unavailable");
		}
		return container;
	}
	private environment() {
		const settings: unknown = JSON.parse(this.env.APP_ENV_JSON);
		if (!settings || typeof settings !== "object" || Array.isArray(settings)) {
			throw new Error("Invalid environment");
		}
		const values: Record<string, string> = {};
		for (const [key, value] of Object.entries(settings)) {
			if (typeof value !== "string") {
				throw new Error("Invalid environment value");
			}
			values[key] = value;
		}
		if (this.env.PASSPORT_PRIVATE_KEY) {
			values.PASSPORT_PRIVATE_KEY = this.env.PASSPORT_PRIVATE_KEY;
		}
		return values;
	}

	private async ready() {
		const container = this.runtime;
		if (!container.running) {
			container.start({
				image: container.images.base,
				instance: { vcpu: 1, memoryMib: 2048, diskMb: 6000 },
				enableInternet: true,
				env: this.environment(),
			});
			await container.setInactivityTimeout(maintenanceMs);
		}
		const service = container.getTcpPort(port);
		for (let attempt = 0; attempt < 90; attempt++) {
			try {
				const check = await service.fetch("http://container/up", {
					signal: AbortSignal.timeout(2000),
				});
				await check.body?.cancel();
				if (check.ok) {
					return;
				}
			} catch {
				// The entrypoint runs migrations before binding the port.
			}
			if (!container.running) {
				break;
			}
			await new Promise((resolve) => {
				setTimeout(resolve, 500);
			});
		}
		throw new Error("Shoutrrr did not reach readiness");
	}

	private async ensureRunning(interactive: boolean) {
		this.starting ??= this.ready().finally(() => {
			this.starting = undefined;
		});
		await this.starting;
		if (interactive) {
			await this.ctx.storage.put("activeUntil", Date.now() + interactiveMs);
		}
		const remaining = ((await this.ctx.storage.get<number>("activeUntil")) ?? 0) - Date.now();
		await this.runtime.setInactivityTimeout(Math.max(maintenanceMs, remaining));
	}

	private async refreshSchedule() {
		const proc = await this.runtime.exec(["/usr/local/bin/php", "-r", inspectSchedule], {
			cwd: "/var/www/html",
			user: "www-data",
			// Cloudflare exec processes do not inherit the container's environment.
			env: this.environment(),
			signal: AbortSignal.timeout(15_000),
		});
		const output = await proc.output();
		if (output.exitCode !== 0) {
			throw new Error("Could not inspect publishing schedule");
		}
		const state: unknown = JSON.parse(new TextDecoder().decode(output.stdout));
		if (
			!state ||
			typeof state !== "object" ||
			!("owner" in state) ||
			typeof state.owner !== "boolean" ||
			!("post" in state) ||
			(state.post !== null && typeof state.post !== "number") ||
			!("job" in state) ||
			(state.job !== null && typeof state.job !== "number")
		) {
			throw new Error("Invalid schedule response");
		}
		const { owner, post, job } = state;
		if (owner) {
			await this.ctx.storage.put("claimed", true);
		}
		const now = Date.now();
		const wake = Math.min(nextAlarm(now, post), nextAlarm(now, job));
		if (Number.isFinite(wake)) {
			const previous = await this.ctx.storage.getAlarm();
			if (previous === null || previous > wake) {
				await this.ctx.storage.setAlarm(wake);
			}
		}
	}

	async alarm() {
		await this.tick();
	}

	async tick() {
		await this.ensureRunning(false);
		await this.refreshSchedule();
	}

	async fetch(request: Request) {
		const url = new URL(request.url);
		if (url.href === "https://internal.invalid/tick") {
			await this.tick();
			return new Response(null, { status: 204 });
		}
		const claimed = await this.ctx.storage.get<boolean>("claimed");
		if (!claimed && url.pathname === "/_setup" && request.method === "POST") {
			const key = (await request.formData()).get("key");
			if (!this.env.SETUP_KEY || key !== this.env.SETUP_KEY) {
				return new Response(null, { status: 403 });
			}
			// Recheck the database if the initial registration's background task failed.
			await this.tick();
			if (await this.ctx.storage.get<boolean>("claimed")) {
				return Response.redirect(origin + "/login", 303);
			}
			return new Response(null, {
				status: 303,
				headers: {
					location: origin + "/register",
					"cache-control": "no-store",
					"set-cookie":
						setupCookie +
						"=" +
						key +
						"; Secure; HttpOnly; SameSite=Lax; Path=/; Max-Age=1800",
				},
			});
		}
		const cookies = (request.headers.get("cookie") ?? "").split(/;\s*/);
		if (
			!claimed &&
			url.pathname !== "/up" &&
			(!this.env.SETUP_KEY || !cookies.includes(setupCookie + "=" + this.env.SETUP_KEY))
		) {
			return new Response("Owner setup pending.", {
				status: 403,
				headers: { "cache-control": "no-store" },
			});
		}
		const forwarded = forwardRequest(request);
		forwarded.headers.set(
			"cookie",
			cookies.filter((item) => !item.startsWith(setupCookie + "=")).join("; "),
		);
		await this.ensureRunning(true);
		const response = await this.runtime.getTcpPort(port).fetch(forwarded);
		if (request.method !== "GET" && request.method !== "HEAD") {
			// A write may schedule a post earlier than the current alarm.
			if (claimed) {
				this.ctx.waitUntil(this.refreshSchedule());
			} else {
				await this.refreshSchedule();
			}
		}
		return consentResponse(request, response);
	}
}

export default {
	async fetch(request: Request, env: Env) {
		if (new URL(request.url).origin !== origin) {
			return new Response(null, { status: 404 });
		}
		return env.APP.getByName("main").fetch(request);
	},
	async scheduled(_controller: ScheduledController, env: Env) {
		const result = await env.APP.getByName("main").fetch("https://internal.invalid/tick");
		if (!result.ok) {
			throw new Error("Maintenance failed");
		}
	},
} satisfies ExportedHandler<Env>;
