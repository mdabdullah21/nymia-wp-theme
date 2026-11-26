#!/usr/bin/env python3
"""
Nymia WordPress Theme — GitHub Auto-Sync & Version Bump Tool
============================================================
Automates:
1. Version bumping in style.css and functions.php (patch / minor / major)
2. Staging all theme changes (git add)
3. Creating structured Git commit: vX.Y.Z: <message>
4. Creating Git version tag: vX.Y.Z
5. Pushing to GitHub (origin main --tags)
"""

import os
import re
import sys
import argparse
import subprocess

THEME_DIR = os.path.dirname(os.path.abspath(__file__))
STYLE_CSS = os.path.join(THEME_DIR, 'style.css')
FUNCTIONS_PHP = os.path.join(THEME_DIR, 'functions.php')
GITHUB_REPO_URL = "https://github.com/mdabdullah21/nymia-wp-theme"


def get_current_version():
    with open(STYLE_CSS, 'r', encoding='utf-8') as f:
        content = f.read()
    m = re.search(r'Version:\s*([0-9]+\.[0-9]+\.[0-9]+)', content, re.IGNORECASE)
    if not m:
        raise ValueError("Could not find Version in style.css")
    return m.group(1)


def bump_version_string(ver, bump_type='patch'):
    parts = [int(p) for p in ver.split('.')]
    if len(parts) != 3:
        raise ValueError(f"Invalid semver version: {ver}")
    if bump_type == 'major':
        parts[0] += 1
        parts[1] = 0
        parts[2] = 0
    elif bump_type == 'minor':
        parts[1] += 1
        parts[2] = 0
    elif bump_type == 'patch':
        parts[2] += 1
    return f"{parts[0]}.{parts[1]}.{parts[2]}"


def update_version_in_files(new_ver):
    # 1. Update style.css
    with open(STYLE_CSS, 'r', encoding='utf-8') as f:
        style_content = f.read()
    new_style = re.sub(
        r'(Version:\s*)([0-9]+\.[0-9]+\.[0-9]+)',
        rf'\g<1>{new_ver}',
        style_content,
        flags=re.IGNORECASE
    )
    with open(STYLE_CSS, 'w', encoding='utf-8') as f:
        f.write(new_style)

    # 2. Update functions.php
    with open(FUNCTIONS_PHP, 'r', encoding='utf-8') as f:
        func_content = f.read()
    new_func = re.sub(
        r"(\* @version\s+)([0-9]+\.[0-9]+\.[0-9]+)",
        rf"\g<1>{new_ver}",
        func_content
    )
    new_func = re.sub(
        r"(define\('NYMIA_THEME_VERSION',\s*')([0-9]+\.[0-9]+\.[0-9]+)('\);)",
        rf"\g<1>{new_ver}\g<3>",
        new_func
    )
    with open(FUNCTIONS_PHP, 'w', encoding='utf-8') as f:
        f.write(new_func)


def run_git(args, check=True):
    cmd = ['git'] + args
    result = subprocess.run(cmd, cwd=THEME_DIR, text=True, capture_output=True)
    if check and result.returncode != 0:
        print(f"[GIT ERROR] {' '.join(cmd)}")
        if result.stdout:
            print(result.stdout)
        if result.stderr:
            print(result.stderr)
        sys.exit(result.returncode)
    return result


def main():
    parser = argparse.ArgumentParser(description="Auto bump version and sync theme changes to GitHub.")
    parser.add_argument("message", nargs="?", default="", help="Commit message describing the update.")
    parser.add_argument("--bump", choices=['patch', 'minor', 'major', 'none'], default='patch',
                        help="Version bump type (default: patch). Use 'none' to keep current version.")
    parser.add_argument("--set-version", default="", help="Manually set a specific version (e.g. 4.3.0).")
    parser.add_argument("--no-push", action="store_true", help="Stage, bump and commit locally without pushing.")

    args = parser.parse_args()

    # Verify git repository
    git_dir = os.path.join(THEME_DIR, '.git')
    if not os.path.exists(git_dir):
        print("[ERROR] Theme is not a Git repository. Run 'git init' first.")
        sys.exit(1)

    curr_ver = get_current_version()
    print(f"[*] Current Theme Version: {curr_ver}")

    # Determine target version
    if args.set_version:
        target_ver = args.set_version
    elif args.bump != 'none':
        target_ver = bump_version_string(curr_ver, args.bump)
    else:
        target_ver = curr_ver

    # Check git status before bump
    status_before = run_git(['status', '--porcelain']).stdout.strip()
    if not status_before and target_ver == curr_ver:
        print("[OK] No uncommitted changes and no version bump requested. Working tree clean.")
        return

    # Prompt or fallback for message
    msg = args.message.strip()
    if not msg:
        msg = f"Update theme to v{target_ver}"

    if target_ver != curr_ver:
        print(f"[+] Bumping version: {curr_ver} -> {target_ver} in style.css & functions.php")
        update_version_in_files(target_ver)

    # Stage files
    print("[+] Staging changes: git add -A")
    run_git(['add', '-A'])

    commit_title = f"v{target_ver}: {msg}"
    print(f"[+] Committing: {commit_title}")
    run_git(['commit', '-m', commit_title])

    # Tag version
    tag_name = f"v{target_ver}"
    print(f"[+] Creating Git Tag: {tag_name}")
    # Delete local tag if already exists on another commit
    run_git(['tag', '-d', tag_name], check=False)
    run_git(['tag', '-a', tag_name, '-m', f"Release {tag_name}: {msg}"])

    if not args.no_push:
        print(f"[+] Pushing to GitHub (origin main --tags)...")
        run_git(['push', 'origin', 'main', '--tags'])
        print("\n=======================================================")
        print(f" [SUCCESS] GitHub Theme Post Updated Successfully!")
        print(f" Version : {target_ver}")
        print(f" Tag     : {tag_name}")
        print(f" Repo    : {GITHUB_REPO_URL}")
        print(f" Commits : {GITHUB_REPO_URL}/commits/main")
        print(f" Releases: {GITHUB_REPO_URL}/releases")
        print("=======================================================\n")
    else:
        print(f"\n[OK] Changes committed locally as {tag_name} (push skipped).")


if __name__ == '__main__':
    main()
