#!/usr/bin/env bash
# =============================================================================
#  deploy.sh — Version bump + build zip for Quote Slideshow
#
#  Usage:
#    ./deploy.sh            # patch bump  1.1.0 → 1.1.1
#    ./deploy.sh minor      # minor bump  1.1.0 → 1.2.0
#    ./deploy.sh major      # major bump  1.1.0 → 2.0.0
#    ./deploy.sh --no-bump  # keep current version, just build the zip
# =============================================================================
set -euo pipefail

# ── Config ────────────────────────────────────────────────────────────────────
PLUGIN_FILE="quote-slideshow.php"   # main plugin file
PLUGIN_SLUG="quote-slideshow"       # used for the output zip name
DIST_DIR="./dist"                   # where zips are saved
EXCLUDE=(                           # files/dirs to leave out of the zip
    "*.sh"
    "*.pot"
    "*.po"
    "dist"
    ".git"
    ".gitignore"
    "*.DS_Store"
    "node_modules"
)

# ── Colours ───────────────────────────────────────────────────────────────────
RED='\033[0;31m'; GREEN='\033[0;32m'; YELLOW='\033[1;33m'
CYAN='\033[0;36m'; BOLD='\033[1m'; RESET='\033[0m'

info()    { echo -e "${CYAN}$*${RESET}"; }
success() { echo -e "${GREEN}$*${RESET}"; }
warn()    { echo -e "${YELLOW}$*${RESET}"; }
error()   { echo -e "${RED}$*${RESET}" >&2; exit 1; }
header()  { echo -e "\n${BOLD}$*${RESET}"; }

# ── Sanity checks ─────────────────────────────────────────────────────────────
[[ -f "$PLUGIN_FILE" ]] || error "Cannot find '$PLUGIN_FILE'. Run this script from the plugin root."
command -v python3 &>/dev/null || error "'python3' is not installed."
command -v msgfmt  &>/dev/null || error "'msgfmt' is not installed."

# ── Read current version from the plugin header ───────────────────────────────
CURRENT_VERSION=$(grep -m1 '^ \* Version:' "$PLUGIN_FILE" | sed 's/.*Version:[[:space:]]*//' | tr -d '[:space:]')
[[ -n "$CURRENT_VERSION" ]] || error "Could not read version from $PLUGIN_FILE"

IFS='.' read -r MAJOR MINOR PATCH <<< "$CURRENT_VERSION"

# ── Parse argument ────────────────────────────────────────────────────────────
BUMP_TYPE="${1:-patch}"
NO_BUMP=false

if [[ "$BUMP_TYPE" == "--no-bump" ]]; then
    NO_BUMP=true
    NEW_VERSION="$CURRENT_VERSION"
elif [[ "$BUMP_TYPE" == "major" ]]; then
    NEW_VERSION="$((MAJOR + 1)).0.0"
elif [[ "$BUMP_TYPE" == "minor" ]]; then
    NEW_VERSION="${MAJOR}.$((MINOR + 1)).0"
elif [[ "$BUMP_TYPE" == "patch" ]]; then
    NEW_VERSION="${MAJOR}.${MINOR}.$((PATCH + 1))"
else
    error "Unknown argument '$BUMP_TYPE'. Use: major | minor | patch | --no-bump"
fi

# ── Summary ───────────────────────────────────────────────────────────────────
header "Quote Slideshow — Deploy Script"
info "Current version : ${BOLD}${CURRENT_VERSION}${RESET}"
if $NO_BUMP; then
    info "Version bump    : skipped"
else
    info "Bump type       : ${BOLD}${BUMP_TYPE}${RESET}"
    info "New version     : ${BOLD}${NEW_VERSION}${RESET}"
fi

echo ""
read -rp "$(echo -e "${YELLOW}Proceed?${RESET} [y/N] ")" CONFIRM
[[ "${CONFIRM,,}" == "y" ]] || { warn "Aborted."; exit 0; }

# ── Bump version numbers in source files ──────────────────────────────────────
if ! $NO_BUMP; then
    header "1. Bumping version to $NEW_VERSION"

    # Plugin header:  * Version: x.x.x
    sed -i "s/^ \* Version:.*/ * Version: ${NEW_VERSION}/" "$PLUGIN_FILE"
    success "Updated plugin header in $PLUGIN_FILE"

    # wp_enqueue_style / wp_enqueue_script version strings ('x.x.x')
    sed -i "s/'${CURRENT_VERSION}'/'${NEW_VERSION}'/g" "$PLUGIN_FILE"
    success "Updated enqueue version strings in $PLUGIN_FILE"

    # PO / POT headers
    for f in languages/*.po languages/*.pot; do
        [[ -f "$f" ]] || continue
        sed -i "s/Quote Slideshow ${CURRENT_VERSION}/Quote Slideshow ${NEW_VERSION}/" "$f"
        success "Updated version in $f"
    done
else
    header "1. Skipping version bump"
fi

# ── Recompile .po → .mo via msgfmt ───────────────────────────────────────────
header "2. Compiling translation files (.po → .mo)"
COMPILED=0
for PO_FILE in languages/*.po; do
    [[ -f "$PO_FILE" ]] || continue
    MO_FILE="${PO_FILE%.po}.mo"
    msgfmt "$PO_FILE" -o "$MO_FILE"
    success "Compiled $PO_FILE → $MO_FILE"
    COMPILED=$((COMPILED + 1))
done
[[ $COMPILED -eq 0 ]] && warn "No .po files found — skipping."

# ── Build the zip via Python's built-in zipfile ───────────────────────────────
header "3. Building zip"

mkdir -p "$DIST_DIR"
ZIP_NAME="${PLUGIN_SLUG}-${NEW_VERSION}.zip"
ZIP_PATH="${DIST_DIR}/${ZIP_NAME}"

# Pass config to Python via env vars to avoid shell-quoting headaches
PLUGIN_SLUG="$PLUGIN_SLUG" \
ZIP_PATH="$ZIP_PATH" \
EXCLUDE_PATTERNS="${EXCLUDE[*]}" \
python3 - <<'PYEOF'
import os, zipfile, fnmatch
from pathlib import Path

slug     = os.environ["PLUGIN_SLUG"]
zip_path = os.environ["ZIP_PATH"]
excludes = os.environ["EXCLUDE_PATTERNS"].split()

plugin_root = Path(".").resolve()

with zipfile.ZipFile(zip_path, "w", zipfile.ZIP_DEFLATED) as zf:
    for path in sorted(plugin_root.rglob("*")):
        if not path.is_file():
            continue
        rel = path.relative_to(plugin_root)
        # Skip if any component of the path matches an exclude pattern
        if any(fnmatch.fnmatch(part, pat) for part in rel.parts for pat in excludes):
            continue
        # Store inside a top-level slug/ folder — required by WordPress
        zf.write(path, Path(slug) / rel)
PYEOF

ZIP_SIZE=$(du -sh "$ZIP_PATH" | cut -f1)
success "Created ${BOLD}${ZIP_PATH}${RESET} (${ZIP_SIZE})"

# ── Done ──────────────────────────────────────────────────────────────────────
header "Done"
echo -e "  Plugin slug : ${BOLD}${PLUGIN_SLUG}${RESET}"
echo -e "  Version     : ${BOLD}${NEW_VERSION}${RESET}"
echo -e "  Package     : ${BOLD}${ZIP_PATH}${RESET}"
echo ""
