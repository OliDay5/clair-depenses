#!/usr/bin/env bash
set -euo pipefail

namespace="${DOCKERHUB_NAMESPACE:-${1:-}}"
version="${CLAIR_VERSION:-${2:-0.6.0}}"
repository="${DOCKERHUB_REPOSITORY:-clair-depenses}"
dry_run="${DRY_RUN:-false}"

if [[ ! "${namespace}" =~ ^[a-z0-9][a-z0-9_-]*$ ]]; then
  echo "Usage : $0 VOTRE_DOCKER_ID [VERSION]" >&2
  echo "Exemple : $0 oliday5 0.6.0" >&2
  exit 1
fi

if [[ ! "${repository}" =~ ^[a-z0-9][a-z0-9_-]*$ ]]; then
  echo "DOCKERHUB_REPOSITORY est invalide." >&2
  exit 1
fi

if [[ ! "${version}" =~ ^[0-9]+\.[0-9]+\.[0-9]+([.-][a-zA-Z0-9._-]+)?$ ]]; then
  echo "La version doit ressembler à 0.6.0 ou 0.6.0-rc1." >&2
  exit 1
fi

image="docker.io/${namespace}/${repository}"

if [[ "${dry_run}" == "true" ]]; then
  printf 'docker buildx build --platform linux/amd64,linux/arm64 '
  printf '%q ' --build-arg "CLAIR_VERSION=${version}"
  printf '%q ' --tag "${image}:${version}"
  printf '%q ' --tag "${image}:latest"
  printf '%q ' --push .
  printf '\n'
  exit 0
fi

if ! command -v docker >/dev/null 2>&1; then
  echo "Docker est introuvable. Installez ou démarrez Docker Desktop." >&2
  exit 1
fi

docker buildx inspect >/dev/null
docker buildx build \
  --platform linux/amd64,linux/arm64 \
  --build-arg "CLAIR_VERSION=${version}" \
  --tag "${image}:${version}" \
  --tag "${image}:latest" \
  --push \
  .

echo "Images publiées :"
echo "  ${image}:${version}"
echo "  ${image}:latest"
echo "Manifestes publiés :"
docker buildx imagetools inspect "${image}:${version}"
