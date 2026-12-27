import { bindings, defineConfig, defineContainer, exports, triggers } from "cf/config";
import * as entrypoint from "./src/index.ts" with { type: "cf-worker" };

declare const process: { env: { SHOUTRRR_IMAGE?: string } };

const app = defineContainer({
	name: "shoutrrr",
	schedulingPolicy: "durable-object",
	images: {
		base: process.env.SHOUTRRR_IMAGE
			? { reference: process.env.SHOUTRRR_IMAGE }
			: {
					dockerfile: "../../Dockerfile",
					buildContext: "../..",
					buildVars: { APP_VERSION: "1.6.0" },
				},
	},
});
export default defineConfig({
	worker: {
		name: "shoutrrr",
		entrypoint,
		compatibilityDate: "2026-12-17",
		domains: ["social.corderocore.com"],
		workersDev: false,
		previewUrls: false,
		env: {
			APP: bindings.durableObject({ worker: "shoutrrr", exportName: "Publisher" }),
			APP_ENV_JSON: bindings.secret(),
			PASSPORT_PRIVATE_KEY: bindings.secret(),
			SETUP_KEY: bindings.secret(),
		},
		exports: { Publisher: exports.durableObject({ storage: "sqlite", container: app }) },
		// Start before Laravel's quarter-hour tasks and daily housekeeping.
		triggers: [
			triggers.scheduled({ schedule: "14,29,44,59 * * * *" }),
			triggers.scheduled({ schedule: "9,19 2 * * *" }),
		],
	},
	containers: [app],
});
