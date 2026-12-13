#!/usr/bin/env bash
#
# Publish Kings Enterprises to GitHub.
#
#   bash publish.sh "Describe the change"
#
# It uses one repository for ever: kings-enterprises.
# The token comes from the GITHUB_TOKEN secret. It is never saved in a file.
#
set -euo pipefail

cd "$(dirname "$0")"

TOKEN="${GITHUB_TOKEN:-${GH_TOKEN:-}}"
REPO="${GITHUB_REPO:-kings-enterprises}"
MESSAGE="${1:-Website update}"
API="https://api.github.com"

if [ -z "$TOKEN" ]; then
    echo "No GitHub token found." >&2
    echo "Save a token in Settings -> Project settings -> Secrets as GITHUB_TOKEN." >&2
    echo "The name must be exactly GITHUB_TOKEN, with no spaces." >&2
    exit 1
fi

OWNER="${GITHUB_OWNER:-}"
if [ -z "$OWNER" ]; then
    OWNER="$(curl -fsS -H "Authorization: Bearer ${TOKEN}" -H "Accept: application/vnd.github+json" \
        "${API}/user" | sed -n 's/.*"login":[[:space:]]*"\([^"]*\)".*/\1/p' | head -1)"
fi

if [ -z "$OWNER" ]; then
    echo "Could not read your GitHub account. Check that the token is valid." >&2
    exit 1
fi

# Create the repository once. Later runs find it and only push.
STATUS="$(curl -s -o /dev/null -w '%{http_code}' -H "Authorization: Bearer ${TOKEN}" \
    -H "Accept: application/vnd.github+json" "${API}/repos/${OWNER}/${REPO}")"

if [ "$STATUS" = "404" ]; then
    CREATE_CODE="$(curl -s -o /tmp/gh-create.json -w '%{http_code}' -X POST \
        -H "Authorization: Bearer ${TOKEN}" -H "Accept: application/vnd.github+json" \
        -H "X-GitHub-Api-Version: 2022-11-28" "${API}/user/repos" \
        -d "{\"name\":\"${REPO}\",\"private\":true,\"description\":\"Kings Enterprises website\"}")"

    if [ "$CREATE_CODE" = "201" ]; then
        echo "Created https://github.com/${OWNER}/${REPO} (private)"
    else
        echo "GitHub would not create the repository (HTTP ${CREATE_CODE})." >&2
        echo "The token can push files but cannot create a repository." >&2
        echo "Create an empty private repository named ${REPO} on github.com, then run this script again." >&2
        exit 1
    fi
elif [ "$STATUS" != "200" ]; then
    echo "GitHub answered ${STATUS}. Check the token permissions." >&2
    exit 1
fi

# Save every local change as a commit.
if [ -n "$(git status --porcelain)" ]; then
    git add -A
    git -c user.name="Kings Enterprises" -c user.email="kings-enterprises@users.noreply.github.com" \
        commit -q -m "${MESSAGE}"
    echo "Committed: ${MESSAGE}"
fi

# Push. The token is used for this one command only, never written to .git/config.
git remote remove origin 2>/dev/null || true
git remote add origin "https://github.com/${OWNER}/${REPO}.git"
git push -q "https://x-access-token:${TOKEN}@github.com/${OWNER}/${REPO}.git" "HEAD:main"
git branch -q --set-upstream-to=origin/main main 2>/dev/null || true

echo "Pushed to https://github.com/${OWNER}/${REPO}"
