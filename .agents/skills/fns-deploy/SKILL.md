---
name: fns-deploy
description: >-
  Mandatory default Git commit, push, merge-to-main, and Render deployment
  workflow for FNS. Use whenever committing, pushing, merging, or deploying
  any approved V2 changes.
---

# FNS — Default Git Commit, `v2 → main` Merge & Render Deploy Skill

## Strict Rules (Always Follow)

1. **Always ask before committing/pushing**
   - NEVER run `git commit` or `git push` until the user explicitly confirms the changes.
   - Leave changes uncommitted while testing/reviewing so the user can approve first.

2. **`v1` and `v1.0.0` are permanently frozen**
   - NEVER commit, merge, rebase, force-push, or move the `v1` branch (`3ea3a2e`) or the `v1.0.0` tag (`744682e`).
   - All ongoing development happens exclusively on `v2`.

3. **Default workflow when the user approves pushing `v2`**
   Once the user explicitly approves committing & pushing `v2`:
   1. Verify tests/checks are green and `git status` contains only intended files.
   2. Commit on `v2` and push:
      ```powershell
      git checkout v2
      git add <intended-files>
      git commit -m "<clear message>"
      git push origin v2
      ```
   3. Merge `v2` into `main` and push `main` (which triggers Render live auto-deploy at `https://fns-80a0.onrender.com`):
      ```powershell
      git checkout main
      git merge --ff-only v2
      git push origin main
      git checkout v2
      ```
      *(If `main` has diverged and `--ff-only` fails, stop and ask the user before attempting a merge commit or conflict resolution.)*
   4. Always switch back to `v2` immediately after pushing `main`.
   5. Verify `v1` and `v1.0.0` remain untouched and working tree is clean.

4. **Database safety (shared Live Neon Postgres)**
   - Both V1 rollback and V2 live share the same Live Neon Postgres database.
   - All migrations must be **additive-only** (new indexes, nullable columns, new tables). Never drop/rename columns or change column types in a way that breaks V1.
   - Render runs `php artisan migrate --force` automatically on deploy via `docker/entrypoint.sh`.

5. **Post-deploy reminder**
   - Tell the user Render will auto-deploy `main` (`https://fns-80a0.onrender.com`).
   - If layout/shell/PJAX/SVG-sprite files changed, remind the user to do one hard refresh (`Ctrl+F5`) after deploy completes.
