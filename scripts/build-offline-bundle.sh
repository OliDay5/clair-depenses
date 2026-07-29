#!/usr/bin/env bash
set -euo pipefail

version="${1:-0.5.0}"
image="clair-depenses:${version}"
archive="offline/clair-depenses-${version}-linux-amd64.tar"

mkdir -p offline
docker buildx build \
  --platform linux/amd64 \
  --build-arg "CLAIR_VERSION=${version}" \
  --load \
  --tag "${image}" \
  .
docker save --output "${archive}" "${image}"

if command -v sha256sum >/dev/null 2>&1; then
  sha256sum "${archive}" > "${archive}.sha256"
else
  shasum -a 256 "${archive}" > "${archive}.sha256"
fi

echo "Paquet hors-ligne créé : ${archive}"
