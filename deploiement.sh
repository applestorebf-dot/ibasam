#!/usr/bin/env bash
# =============================================================
# SAMAK — Script de mise en ligne (Cloudflare)
# Usage :
#   export CLOUDFLARE_API_TOKEN="votre-jeton-cloudflare"
#   export ADMIN_PASSWORD="votre-mot-de-passe-admin"   # quand vous l'aurez
#   bash deploiement.sh
# =============================================================
set -euo pipefail

export PATH=/home/user/tools/node22/bin:$PATH
export HOME=/home/user/tools/home
export XDG_CONFIG_HOME=/home/user/tools/xdg
export CLOUDFLARE_ACCOUNT_ID="${CLOUDFLARE_ACCOUNT_ID:-29c1bf9ad2f875058fdbe60da4131811}"
export CLOUDFLARE_API_TOKEN="${CLOUDFLARE_API_TOKEN:?Exportez CLOUDFLARE_API_TOKEN avant de lancer}"

WHATSAPP_NUMBER="${WHATSAPP_NUMBER:-22658451680}"
JWT_SECRET="${JWT_SECRET:-$(head -c 24 /dev/urandom | base64 | tr -d '/+=')}"
WR="node node_modules/wrangler/bin/wrangler.js"
cd "$(dirname "$0")/samak"

echo "— 1. Création de la base D1 « samak-db » (si elle n'existe pas) —"
DBID=$(curl -s "https://api.cloudflare.com/client/v4/accounts/${CLOUDFLARE_ACCOUNT_ID}/d1/database" \
  -H "Authorization: Bearer ${CLOUDFLARE_API_TOKEN}" \
  | python3 -c "import json,sys;d=json.load(sys.stdin);rs=[x for x in (d.get('result') or []) if x['name']=='samak-db'];print(rs[0]['uuid'] if rs else '')")
if [ -z "$DBID" ]; then
  DBID=$(curl -s -X POST "https://api.cloudflare.com/client/v4/accounts/${CLOUDFLARE_ACCOUNT_ID}/d1/database" \
    -H "Authorization: Bearer ${CLOUDFLARE_API_TOKEN}" -H "Content-Type: application/json" \
    -d '{"name":"samak-db"}' | python3 -c "import json,sys;d=json.load(sys.stdin);print(d['result']['uuid'] if d.get('success') else '')")
fi
[ -n "$DBID" ] || { echo "ÉCHEC : impossible de créer la base D1 — vérifiez la permission « Workers D1 : Edit » du jeton."; exit 1; }
echo "   base samak-db = ${DBID}"

echo "— 2. Configuration de la base dans le code —"
python3 - "$DBID" << 'PY'
import re,sys
dbid=sys.argv[1]
p='vite.config.ts'; s=open(p,encoding='utf-8').read()
s=re.sub(r'database_name: "[^"]+"', 'database_name: "samak-db"', s)
s=re.sub(r'database_id: "[^"]+"', f'database_id: "{dbid}"', s)
open(p,'w',encoding='utf-8').write(s); print('   vite.config.ts ✓')
PY

echo "— 3. Compilation —"
npm run build 2>&1 | grep -E "Build complete|Build failed" || true

echo "— 4. Application des migrations (base en ligne) —"
HAS_USERS=$($WR d1 execute samak-db --remote --yes --config dist/server/wrangler.json --command "SELECT count(*) AS n FROM sqlite_master WHERE type='table' AND name='users'" 2>/dev/null | python3 -c "import sys,re;t=sys.stdin.read();m=re.search(r'\"n\":\s*(\d+)',t);print(m.group(1) if m else '0')")
if [ "$HAS_USERS" = "0" ]; then
  $WR d1 execute samak-db --remote --yes --config dist/server/wrangler.json --file drizzle/0000_samak.sql 2>&1 | tail -1
else
  echo "   (schéma déjà en place — étape ignorée)"
fi
$WR d1 execute samak-db --remote --yes --config dist/server/wrangler.json --file drizzle/0001_site_settings.sql 2>&1 | tail -1

echo "— 5. Publication du site —"
$WR deploy --config dist/server/wrangler.json 2>&1 | grep -E "https://|Deployed|Uploaded|Success" || true

echo "— 6. Configuration des secrets —"
echo -n "$WHATSAPP_NUMBER" | $WR secret put WHATSAPP_NUMBER --config dist/server/wrangler.json >/dev/null 2>&1 && echo "   WHATSAPP_NUMBER ✓"
echo -n "$JWT_SECRET"      | $WR secret put JWT_SECRET --config dist/server/wrangler.json >/dev/null 2>&1 && echo "   JWT_SECRET ✓"
echo -n "true"             | $WR secret put DEMO_MODE --config dist/server/wrangler.json >/dev/null 2>&1 && echo "   DEMO_MODE=true ✓ (paiements en démo tant que les clés CinetPay manquent)"
if [ -n "${ADMIN_PASSWORD:-}" ]; then
  echo -n "$ADMIN_PASSWORD" | $WR secret put ADMIN_PASSWORD --config dist/server/wrangler.json >/dev/null 2>&1 && echo "   ADMIN_PASSWORD ✓"
fi

echo ""
echo "✅ Mise en ligne terminée — testez l'adresse affichée à l'étape 5."
