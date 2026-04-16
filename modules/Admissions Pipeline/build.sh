#!/bin/bash
# Build script for Admissions Pipeline module
# Creates a distributable zip file for installation on other Gibbon instances.
#
# Usage: cd "modules/Admissions Pipeline" && bash build.sh

set -e

MODULE_NAME="Admissions Pipeline"
VERSION=$(php -r "include 'version.php'; echo \$version;")
ARCHIVE_NAME="Admissions_Pipeline-v${VERSION}.zip"
BUILD_DIR=$(mktemp -d)

echo "Building ${MODULE_NAME} v${VERSION}..."
echo ""

# Create module directory inside temp build dir
TARGET="${BUILD_DIR}/${MODULE_NAME}"
mkdir -p "${TARGET}/src/Domain"

# Copy PHP files (module root)
cp *.php "${TARGET}/"

# Copy src/ — all PHP files in src/ and src/Domain/
cp src/*.php "${TARGET}/src/"
cp src/Domain/*.php "${TARGET}/src/Domain/"

# Remove build/test scripts from the package
rm -f "${TARGET}/build.sh"
rm -f "${TARGET}/_test"*.sh
rm -f "${TARGET}/_test"*.php
rm -f "${TARGET}/_set_password.php"

# Copy css if it exists
if [ -d "css" ]; then
    cp -r css "${TARGET}/"
fi

# Copy js if it exists
if [ -d "js" ]; then
    cp -r js "${TARGET}/"
fi

# Do NOT include uploads/ — that's runtime data

# Verify key files exist
for f in manifest.php version.php CHANGEDB.php index.php; do
    if [ ! -f "${TARGET}/${f}" ]; then
        echo "ERROR: Missing required file: ${f}"
        rm -rf "${BUILD_DIR}"
        exit 1
    fi
done

# Count files
FILE_COUNT=$(find "${TARGET}" -type f | wc -l | tr -d ' ')
echo "Files included: ${FILE_COUNT}"

# Capture original dir before cd
ORIG_DIR="$(pwd)"

# Create zip
cd "${BUILD_DIR}"
zip -r "${ARCHIVE_NAME}" "${MODULE_NAME}" -x "*.DS_Store" > /dev/null

# Move to original directory
mv "${ARCHIVE_NAME}" "${ORIG_DIR}/"

# Clean up
rm -rf "${BUILD_DIR}"

echo ""
echo "Package created: ${ARCHIVE_NAME}"
echo ""
echo "Install on another Gibbon instance:"
echo "  1. Go to System Admin → Manage Modules"
echo "  2. Upload ${ARCHIVE_NAME}"
echo "  3. Click Install"
echo "  4. Grant permissions under User Admin → Manage Permissions"
