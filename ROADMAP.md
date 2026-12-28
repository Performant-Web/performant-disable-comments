# Roadmap

**Now: v0.1** (the free scope in SPEC §7, and every **v0.1** row of the parity table in SPEC §4). The planner fills this repo's queue with `ready` issues from SPEC.md; the developer takes the highest-priority, then oldest, pickable one (factory DECISIONS rows 90, 94 and 108).

**Build order:** Milestone 1: `Lifecycle` and the lab (§12). Then the components of §9 in their listed order, each with the tests for the features it serves (§8): the logic before the screen that shows it. The admin screen, REST and WP-CLI follow the components they call. Copy diagnostics, the privacy tools, uninstall and the multisite suite come last. Anything in §6 Must never is tested in the same PR as the component it constrains.

**Next:** feedback from the first users, then the Pro candidates in SPEC §7 (in the Pro repo, once v0.1 ships).

**Then: v0.2** (SPEC §7 "v0.2", F11 and F12; every **v0.2** row except WPML (F13 is later: Mike, 2026-12-27: dropped from v0.2, no WPML claim) of the parity table). v0.2 issues do not wait for a v0.1 release.

**v0.2 build order:** (1) `Constants` and F11 (smallest, admin only), (2) F12, which needs `Constants` and touches `Closer`. Each with its tests (SPEC §12) and its §10 front-end budget run in the same PR.

**Then: v0.3** (SPEC §7 "v0.3", F14; DECISIONS row 136): delete existing comments by type, with a count of what will go shown before the delete runs. The first release is not held up by it. The planner files the build issues once this SPEC change merges.
