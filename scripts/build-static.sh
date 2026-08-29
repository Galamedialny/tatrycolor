#!/usr/bin/env bash
set -euo pipefail

rm -rf dist
mkdir -p dist
cp -R assets bodybg css ico img js podstranky vendor dist/
cp ./*.html ./*.txt ./*.xml ./*.php ./.htaccess dist/ 2>/dev/null || true
mkdir -p dist/.openai
cp .openai/hosting.json dist/.openai/hosting.json
