// One release of both packages with the same version: `npm run release -- <version>`, where version
// is 1.2.0, 1.3.0-beta.1, patch, minor or major. Add --dry-run to only run the checks.
//
// 1. Checks: a clean, current main; logged in to npm and GitHub; Pint, PHPStan, Pest, the typecheck,
//    the JavaScript tests and the built registry.
// 2. `npm version` sets package.json, commits "Versie <version>" and tags v<version>.
// 3. Pushes main and the tag. The tag starts the release workflow: Packagist and the GitHub release.
// 4. Waits for that workflow, and publishes to npm only when it passed (a prerelease under "next").
import { execFileSync, spawnSync } from "node:child_process";
import { readFileSync } from "node:fs";

const args = process.argv.slice(2);
const dryRun = args.includes("--dry-run");
const requested = args.find((arg) => !arg.startsWith("--"));

const capture = (command, ...commandArgs) => execFileSync(command, commandArgs, { encoding: "utf8" }).trim();
const succeeds = (command, ...commandArgs) => spawnSync(command, commandArgs, { stdio: "ignore" }).status === 0;
const step = (title) => console.log(`\n▶ ${title}`);
const fail = (message) => {
    console.error(`\n✖ ${message}\n`);
    process.exit(1);
};
const run = (command, ...commandArgs) => {
    if (spawnSync(command, commandArgs, { stdio: "inherit" }).status !== 0) {
        fail(`${command} ${commandArgs.join(" ")} failed.`);
    }
};
const version = () => JSON.parse(readFileSync(new URL("./package.json", import.meta.url), "utf8")).version;

/** The version "patch", "minor" or "major" leads to from the current one, as npm version counts. */
const nextVersion = (current, wanted) => {
    const [major, minor, patch] = current.split("-")[0].split(".").map(Number);

    return {
        major: `${major + 1}.0.0`,
        minor: `${major}.${minor + 1}.0`,
        patch: `${major}.${minor}.${patch + 1}`,
    }[wanted] ?? wanted;
};

if (!requested || !/^(patch|minor|major|\d+\.\d+\.\d+(-[0-9A-Za-z.]+)?)$/.test(requested)) {
    fail("Give the version: npm run release -- 1.2.0 (or patch, minor, major, 1.3.0-beta.1).");
}

step("Checking the checkout");
if (capture("git", "rev-parse", "--abbrev-ref", "HEAD") !== "main") {
    fail("Release from main: git checkout main.");
}
if (capture("git", "status", "--porcelain") !== "") {
    fail("The checkout has changes that are not committed.");
}
run("git", "fetch", "--quiet", "origin", "main", "--tags");
if (capture("git", "rev-parse", "HEAD") !== capture("git", "rev-parse", "origin/main")) {
    fail("main is not the same as on GitHub: git pull (or push) first.");
}
if (!succeeds("npm", "whoami")) {
    fail("Not logged in to npm: npm login.");
}
if (!succeeds("gh", "auth", "status")) {
    fail("Not logged in to GitHub: gh auth login.");
}

step("Running the checks");
run("vendor/bin/pint", "--test");
run("vendor/bin/phpstan", "analyse", "--no-progress", "--memory-limit=1G");
run("vendor/bin/pest", "--compact");
run("npm", "run", "typecheck");
run("npm", "test");
run("npx", "--yes", "shadcn@latest", "build");
if (capture("git", "status", "--porcelain", "public/r") !== "") {
    fail("public/r differs from what `npx shadcn build` makes: commit the built registry first.");
}

if (dryRun) {
    console.log(`\n✔ Ready to release ${nextVersion(version(), requested)} from ${capture("git", "rev-parse", "--short", "HEAD")}. Run it again without --dry-run.\n`);
    process.exit(0);
}

step(`Setting the version to ${requested}`);
run("npm", "version", requested, "-m", "Versie %s");
const released = version();
const tag = `v${released}`;

step(`Pushing main and ${tag}`);
run("git", "push", "origin", "main", tag);

step("Waiting for the release workflow (Packagist and the GitHub release)");
let runId = "";
for (let attempt = 0; attempt < 30 && runId === ""; attempt++) {
    runId = capture("gh", "run", "list", "--workflow", "release.yml", "--branch", tag, "--limit", "1", "--json", "databaseId", "--jq", ".[0].databaseId // empty");
    if (runId === "") {
        spawnSync("sleep", ["5"]);
    }
}
if (runId === "") {
    fail(`The release workflow for ${tag} did not start. Check GitHub Actions, then run: npm publish${released.includes("-") ? " --tag next" : ""}`);
}
if (spawnSync("gh", ["run", "watch", runId, "--exit-status"], { stdio: "inherit" }).status !== 0) {
    fail(`The release workflow for ${tag} failed, so npm was not published. Fix it, then run: npm publish${released.includes("-") ? " --tag next" : ""}`);
}

step(`Publishing ${released} to npm`);
run("npm", "publish", ...(released.includes("-") ? ["--tag", "next"] : []));

const repository = capture("gh", "repo", "view", "--json", "nameWithOwner", "--jq", ".nameWithOwner");
console.log(`
✔ Released ${released}
  GitHub:    https://github.com/${repository}/releases/tag/${tag}
  Packagist: https://packagist.org/packages/${capture("composer", "config", "name")}
  npm:       https://www.npmjs.com/package/${JSON.parse(readFileSync(new URL("./package.json", import.meta.url), "utf8")).name}/v/${released}
`);
