#!/usr/bin/env bash
# -----------------------------------------------------------------------------
# LBAW Laravel Image Build & Upload Script
#
# Purpose:
#   - Builds frontend assets locally
#   - Builds a multi-architecture Docker image (amd64 + arm64)
#   - Pushes the image to GitLab’s Container Registry
#
# Usage:
#   1. Make sure you are logged in: docker login gitlab.up.pt:5050
#   2. Update IMAGE_NAME with your group’s registry path
#   3. Run: ./upload_image.sh
#
# Notes:
#   - Fails immediately on errors (set -euo pipefail)
#   - Uses ./Dockerfile to define the build
#   - Requires Docker Buildx to be enabled
#   - No Composer or Artisan steps run on your machine:
#     PHP dependencies are installed inside the image (see Dockerfile),
#     so your local vendor/ folder is not copied.
#     Laravel caches are not copied into the image (see .dockerignore);
#     the container builds them on startup (see docker_run.sh).
# -----------------------------------------------------------------------------

# Stop execution if a step fails
set -euo pipefail

# Replace with your group's image name
IMAGE_NAME=gitlab.up.pt:5050/lbaw/lbaw2627/lbaw2621

# Build frontend assets before creating the image
npm ci
npm run build

# Build & push image
docker buildx build \
  --platform linux/amd64,linux/arm64 \
  --push \
  -t "$IMAGE_NAME" \
  .
