#!/usr/bin/env bash
# Statický náhľad (Vercel). Ostrý web beží na Exohostingu cez GitHub Action (PHP katalóg a admin fungujú iba tam).
set -euo pipefail

rm -rf dist
mkdir -p dist
for d in assets bodybg css ico img js podstranky vendor media; do
  [ -d "$d" ] && cp -R "$d" dist/
done
cp ./*.html ./*.txt ./*.xml ./.htaccess dist/ 2>/dev/null || true
mkdir -p dist/.openai
cp .openai/hosting.json dist/.openai/hosting.json
