#!/usr/bin/env bash
# Fails if tracked files contain obvious credentials. Patterns only; values are never printed.
set -u
pat='(sk_(live|test)_[A-Za-z0-9]{16,}|GOCSPX-[A-Za-z0-9_-]{16,}|AIza[0-9A-Za-z_-]{30,}|AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE KEY-----|ghp_[A-Za-z0-9]{30,})'
hits=$(git grep -I -l -E "$pat" -- . ':!tools/scan-secrets.sh' ':!tests' ':!docs/security' ':!vendor' || true)
if [ -n "$hits" ]; then echo "Possible credentials in:"; echo "$hits"; exit 1; fi
if git ls-files | grep -E '(^|/)\.env($|\.(local|production|backup))|\.sqlite$|\.sql$'; then echo "Environment or database file is tracked."; exit 1; fi
echo "No credential patterns found."
