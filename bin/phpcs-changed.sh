#!/bin/bash
# Runs PHPCS on the PHP files in its scope (phpcs.xml) changed since the branch left develop:
# committed, staged, unstaged and untracked.

BASE=$(git merge-base HEAD origin/develop 2>/dev/null || git merge-base HEAD develop 2>/dev/null)

FILES=()
while IFS= read -r file; do
	[ -f "$file" ] && FILES+=( "$file" )
done < <(
	{
		[ -n "$BASE" ] && git diff --name-only --diff-filter=d "$BASE"
		git ls-files -om --exclude-standard
	} | grep -E '^(inc/|views/|uninstall\.php$|wp-rocket\.php$)' | grep '\.php$' | sort -u
)

if [ ${#FILES[@]} -gt 0 ]; then
	phpcs --basepath=. "${FILES[@]}"
fi
