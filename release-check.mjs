// Runs before `npm publish` (prepublishOnly): the npm package goes out with the same version as the
// Composer package, so only from a clean checkout of the tag v<version> that is on GitHub.
import { execSync } from "node:child_process";
import { readFileSync } from "node:fs";

const { version } = JSON.parse(readFileSync(new URL("./package.json", import.meta.url), "utf8"));
const tag = `v${version}`;
const run = (command) => execSync(command, { encoding: "utf8" }).trim();
const fail = (message) => {
    console.error(`\nNot published: ${message}\n`);
    process.exit(1);
};

if (run("git status --porcelain") !== "") {
    fail("the checkout has changes that are not committed.");
}

if (!run("git tag --points-at HEAD").split("\n").includes(tag)) {
    fail(`HEAD is not tagged ${tag}. Run \`npm version ${version} -m "Versie %s"\` for a new version, or check out the tag.`);
}

if (run(`git ls-remote --tags origin refs/tags/${tag}`) === "") {
    fail(`the tag ${tag} is not on GitHub yet, so Packagist does not have this version: run \`git push --follow-tags\` first.`);
}

if (version.includes("-") && (process.env.npm_config_tag ?? "latest") === "latest") {
    fail(`${version} is a prerelease: publish it with \`npm publish --tag next\`, so it is not installed by default.`);
}
