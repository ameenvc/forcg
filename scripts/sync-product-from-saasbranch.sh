#!/usr/bin/env bash
set -euo pipefail

# Repeatable product sync from setilas/quickqmlaravel (saasbranch) into ameenvc/forcg.
# Uses an allowlist of product directories plus strict exclusions for SaaS/tenancy,
# Super Admin UI, CI/workflows, package manifests, and shared glue files.

DEFAULT_REPO_URL="https://github.com/setilas/quickqmlaravel.git"
DEFAULT_BRANCH="saasbranch"

REPO_URL="$DEFAULT_REPO_URL"
BRANCH="$DEFAULT_BRANCH"
SOURCE_DIR=""
DRY_RUN=0

usage() {
    cat <<'USAGE'
Usage: scripts/sync-product-from-saasbranch.sh [options]

Options:
  --source <path>   Local checkout of quickqmlaravel saasbranch (skips git clone)
  --repo <url>      Upstream git URL when --source is omitted (default: setilas/quickqmlaravel)
  --branch <name>   Upstream branch when --source is omitted (default: saasbranch)
  --dry-run         Show planned changes and manual-merge diffs without modifying files
  -h, --help        Show this help
USAGE
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --source)
            SOURCE_DIR="${2:-}"
            shift 2
            ;;
        --repo)
            REPO_URL="${2:-}"
            shift 2
            ;;
        --branch)
            BRANCH="${2:-}"
            shift 2
            ;;
        --dry-run)
            DRY_RUN=1
            shift
            ;;
        -h|--help)
            usage
            exit 0
            ;;
        *)
            echo "ERROR: Unknown argument: $1" >&2
            usage >&2
            exit 2
            ;;
    esac
done

TARGET_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
TMP_DIR=""
CHANGES_LOG=""
cleanup() {
    if [[ -n "$CHANGES_LOG" && -f "$CHANGES_LOG" ]]; then
        rm -f "$CHANGES_LOG"
    fi
    if [[ -n "$TMP_DIR" && -d "$TMP_DIR" ]]; then
        rm -rf "$TMP_DIR"
    fi
}
trap cleanup EXIT

if [[ -z "$SOURCE_DIR" ]]; then
    TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/quickqmlaravel-sync.XXXXXX")"
    echo "Cloning $REPO_URL ($BRANCH) into temporary directory..."
    git clone --depth 1 --single-branch --branch "$BRANCH" "$REPO_URL" "$TMP_DIR/src"
    SOURCE_DIR="$TMP_DIR/src"
else
    if [[ ! -d "$SOURCE_DIR" ]]; then
        echo "ERROR: --source directory does not exist: $SOURCE_DIR" >&2
        exit 1
    fi
    SOURCE_DIR="$(cd "$SOURCE_DIR" && pwd)"
fi

# Security gate: refuse compromised source trees before copying anything.
echo "Running security checks on source: $SOURCE_DIR"
if [[ -f "$SOURCE_DIR/package.json" ]]; then
    python3 - "$SOURCE_DIR/package.json" <<'PY'
import json, sys
path = sys.argv[1]
with open(path, 'r', encoding='utf-8') as f:
    data = json.load(f)
scripts = data.get('scripts') or {}
if 'postinstall' in scripts:
    print(f"SECURITY REFUSAL: {path} contains a postinstall script: {scripts['postinstall']!r}", file=sys.stderr)
    sys.exit(1)
PY
fi

if [[ -d "$SOURCE_DIR/.github" ]]; then
    if grep -rIl --exclude-dir=.git "oast.fun" "$SOURCE_DIR/.github" >/dev/null 2>&1; then
        echo "SECURITY REFUSAL: .github contains references to oast.fun:" >&2
        grep -rnI --exclude-dir=.git "oast.fun" "$SOURCE_DIR/.github" >&2 || true
        exit 1
    fi
    if find "$SOURCE_DIR/.github/workflows" -maxdepth 1 -type f \( -name 'ci-*.yml' -o -name 'ci-*.yaml' -o -name 'sync-*.yml' -o -name 'sync-*.yaml' \) 2>/dev/null | grep -q .; then
        echo "SECURITY REFUSAL: .github/workflows contains suspicious ci-*.yml / sync-*.yml files:" >&2
        find "$SOURCE_DIR/.github/workflows" -maxdepth 1 -type f \( -name 'ci-*.yml' -o -name 'ci-*.yaml' -o -name 'sync-*.yml' -o -name 'sync-*.yaml' \) >&2
        exit 1
    fi
fi

SOURCE_REV="unknown"
SOURCE_BRANCH="$BRANCH"
if git -C "$SOURCE_DIR" rev-parse HEAD >/dev/null 2>&1; then
    SOURCE_REV="$(git -C "$SOURCE_DIR" rev-parse HEAD)"
    DETECTED_BRANCH="$(git -C "$SOURCE_DIR" rev-parse --abbrev-ref HEAD 2>/dev/null || true)"
    if [[ -n "$DETECTED_BRANCH" && "$DETECTED_BRANCH" != "HEAD" ]]; then
        SOURCE_BRANCH="$DETECTED_BRANCH"
    fi
fi

echo "Source commit: $SOURCE_REV (branch: $SOURCE_BRANCH)"
echo "Target repo:   $TARGET_DIR"
if [[ "$DRY_RUN" -eq 1 ]]; then
    echo "Mode:          DRY RUN (no files will be modified)"
else
    echo "Mode:          APPLY"
fi

# Strictly protected paths (relative to repo root). Never overwritten by rsync.
PROTECTED_EXCLUDES=(
    # SaaS & tenancy core
    "/app/Tenancy/"
    "/app/Http/Controllers/Saas/"
    "/app/Http/Middleware/Saas*"
    "/app/Http/Middleware/EnsureTenantContext.php"
    "/app/Http/Middleware/TenantApplication.php"
    "/app/Http/Middleware/ConditionalMFAMiddleware.php"
    "/app/Http/Middleware/LastUserActivity.php"
    "/app/Http/Middleware/LastSeenUserActivity.php"
    "/app/Http/Middleware/TrackModuleActivity.php"
    "/app/Console/Commands/Saas/"
    "/app/Providers/"
    "/app/Exceptions/Handler.php"
    "/app/SuperAdmin.php"
    "/app/Http/Kernel.php"
    "/app/Console/Kernel.php"
    # Shared/tenancy-hooked controllers
    "/app/Http/Controllers/SuperAdminController.php"
    "/app/Http/Controllers/Auth/LoginController.php"
    "/app/Http/Controllers/AdminController.php"
    "/app/Http/Controllers/UserController.php"
    "/app/Http/Controllers/CustomFieldController.php"
    "/app/Services/HomeNavigation.php"
    # Configs (tenancy + manual-merge shared configs)
    "/config/tenancy.php"
    "/config/tenant_modules.php"
    "/config/app.php"
    "/config/database.php"
    "/config/filesystems.php"
    "/config/auth.php"
    "/config/logging.php"
    "/config/queue.php"
    "/config/services.php"
    "/config/elfinder.php"
    "/config/my_board.php"
    # Database central & forcg-only migrations / seeders
    "/database/migrations/central/"
    "/database/migrations/2026_12_16_000000_create_module_visits_table.php"
    "/database/seeders/DatabaseSeeder.php"
    # Super Admin views & layouts with tenancy hooks
    "/resources/views/saas/"
    "/resources/views/layouts/backend.blade.php"
    "/resources/oneui-5.12/"
    # Super Admin static assets & local fonts
    "/public/css/saas-admin.css"
    "/public/css/saas-oneui.css"
    "/public/js/saas-admin.js"
    "/public/js/saas-oneui.app.js"
    "/public/js/saas-setup-progress.js"
    "/public/fonts/oneui5/"
    "/public/fonts/inter/"
    # Junk / CI / caches / env
    ".env*"
    ".git/"
    ".github/"
    "*.swp"
    ".DS_Store"
    "ci-*.txt"
)

build_excludes_for_dir() {
    local sub="$1"
    local prefix="/${sub}/"
    for p in "${PROTECTED_EXCLUDES[@]}"; do
        if [[ "$p" == "${prefix}"* ]]; then
            local rel="${p#${prefix}}"
            echo "--exclude=/${rel}"
        elif [[ "$p" != /* ]]; then
            echo "--exclude=${p}"
        fi
    done
}

# Allowlist of product directories to sync (never uses --delete).
SYNC_DIRS=(
    "app"
    "config"
    "database/migrations"
    "database/data"
    "database/seeders/data"
    "public/css"
    "public/js"
    "public/images"
    "public/media"
    "public/fonts"
    "resources/views"
    "resources/lang"
)

RSYNC_BASE=(-rlptD --no-owner --no-group --itemize-changes --checksum)
if [[ "$DRY_RUN" -eq 1 ]]; then
    RSYNC_BASE+=(-n)
fi

NEW_COMMANDS=()
NEW_CONTROLLERS=()
ADDED_COUNT=0
UPDATED_COUNT=0
CHANGES_LOG="$(mktemp "${TMPDIR:-/tmp}/sync-changes.XXXXXX")"

echo ""
echo "=== Syncing allowlisted product directories ==="
for sub in "${SYNC_DIRS[@]}"; do
    if [[ ! -d "$SOURCE_DIR/$sub" ]]; then
        continue
    fi
    if [[ "$DRY_RUN" -eq 0 ]]; then
        mkdir -p "$TARGET_DIR/$sub"
    fi
    mapfile -t DIR_EXCLUDES < <(build_excludes_for_dir "$sub")
    OUT="$(rsync "${RSYNC_BASE[@]}" "${DIR_EXCLUDES[@]}" "$SOURCE_DIR/$sub/" "$TARGET_DIR/$sub/" || true)"
    while IFS= read -r line; do
        [[ -z "$line" ]] && continue
        if [[ "$line" == ">f+++++++++"* ]]; then
            rel="${sub}/${line:12}"
            ADDED_COUNT=$((ADDED_COUNT + 1))
            echo "ADD    $rel" >> "$CHANGES_LOG"
            if [[ "$rel" == app/Console/Commands/*.php ]]; then
                NEW_COMMANDS+=("$rel")
            elif [[ "$rel" == app/Http/Controllers/*.php ]]; then
                NEW_CONTROLLERS+=("$rel")
            fi
        elif [[ "$line" == ">f"* || "$line" == "cf"* ]]; then
            rel="${sub}/${line:12}"
            UPDATED_COUNT=$((UPDATED_COUNT + 1))
            echo "UPDATE $rel" >> "$CHANGES_LOG"
        fi
    done <<< "$OUT"
done

echo "Planned/applied file changes: +${ADDED_COUNT} added, ~${UPDATED_COUNT} updated"
if [[ -s "$CHANGES_LOG" ]]; then
    echo "--- Summary by directory ---"
    awk '{split($2,a,"/"); key=a[1]"/"a[2]; c[$1" "key]++} END {for (k in c) printf "  %4d  %s\n", c[k], k}' "$CHANGES_LOG" | sort
fi

MANUAL_MERGE_FILES=(
    "routes/web.php"
    "routes/api.php"
    "app/Console/Kernel.php"
    "app/Http/Kernel.php"
    "app/Providers/AppServiceProvider.php"
    "app/Providers/AuthServiceProvider.php"
    "app/Providers/RouteServiceProvider.php"
    "app/Exceptions/Handler.php"
    "app/SuperAdmin.php"
    "app/Http/Controllers/Auth/LoginController.php"
    "app/Http/Controllers/AdminController.php"
    "app/Http/Controllers/UserController.php"
    "app/Http/Controllers/CustomFieldController.php"
    "app/Services/HomeNavigation.php"
    "app/Http/Controllers/SuperAdminController.php"
    "app/Http/Middleware/ConditionalMFAMiddleware.php"
    "app/Http/Middleware/LastUserActivity.php"
    "app/Http/Middleware/LastSeenUserActivity.php"
    "app/Http/Middleware/TrackModuleActivity.php"
    "config/app.php"
    "config/database.php"
    "config/filesystems.php"
    "config/auth.php"
    "config/logging.php"
    "config/queue.php"
    "config/services.php"
    "config/elfinder.php"
    "config/my_board.php"
    "composer.json"
    "composer.lock"
    "database/seeders/DatabaseSeeder.php"
    "resources/views/layouts/backend.blade.php"
)

echo ""
echo "=== Protected / Manual-Merge Files Diff Summary ==="
DIFF_MERGE_COUNT=0
for mf in "${MANUAL_MERGE_FILES[@]}"; do
    src_f="$SOURCE_DIR/$mf"
    dst_f="$TARGET_DIR/$mf"
    if [[ ! -f "$src_f" ]]; then
        continue
    fi
    if [[ ! -f "$dst_f" ]]; then
        echo "  MISSING-IN-TARGET  $mf"
        DIFF_MERGE_COUNT=$((DIFF_MERGE_COUNT + 1))
        continue
    fi
    if ! cmp -s "$src_f" "$dst_f"; then
        plus="$(diff -u "$dst_f" "$src_f" | grep -cE '^\+[^+]' || true)"
        minus="$(diff -u "$dst_f" "$src_f" | grep -cE '^-[^-]' || true)"
        printf "  DIFF  +%-5s -%-5s %s\n" "$plus" "$minus" "$mf"
        DIFF_MERGE_COUNT=$((DIFF_MERGE_COUNT + 1))
    fi
done
if [[ "$DIFF_MERGE_COUNT" -eq 0 ]]; then
    echo "  (none differ)"
fi

if [[ "${#NEW_COMMANDS[@]}" -gt 0 ]]; then
    echo ""
    echo "=== Newly Added Console Commands (review app/Console/Kernel.php -> wrap with tenants:run ... --all) ==="
    for c in "${NEW_COMMANDS[@]}"; do
        echo "  - $c"
    done
fi

if [[ "${#NEW_CONTROLLERS[@]}" -gt 0 ]]; then
    echo ""
    echo "=== Newly Added Controllers (review routes/web.php, routes/api.php, config/tenant_modules.php) ==="
    for c in "${NEW_CONTROLLERS[@]}"; do
        echo "  - $c"
    done
fi

if [[ "$DRY_RUN" -eq 0 ]]; then
    SYNC_TIME="$(date -u '+%Y-%m-%dT%H:%M:%SZ')"
    cat > "$TARGET_DIR/.product-sync-rev" <<EOF
repo=${REPO_URL}
branch=${SOURCE_BRANCH}
commit=${SOURCE_REV}
synced_at_utc=${SYNC_TIME}
EOF
    echo ""
    echo "Recorded synced revision in .product-sync-rev ($SOURCE_REV)."
else
    echo ""
    echo "Dry run complete. .product-sync-rev was not modified."
fi
