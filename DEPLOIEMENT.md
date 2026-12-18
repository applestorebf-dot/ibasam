# SAMAK — État de la mise en ligne

*Dernière mise à jour : 17 décembre 2026*

## 🎉 LE SITE EST EN LIGNE

**👉 https://samak.applestorebf.workers.dev**

- Paiement Orange Money : **mode démonstration** (en attente des clés CinetPay)
- WhatsApp configuré : 226 58 45 16 80
- Catalogue de démonstration amorcé automatiquement (44 produits, 4 boutiques)
- Base de données Cloudflare D1 créée et migrée (`samak-db`)

## ⏳ Ce qu'il reste à faire

| # | Élément | Statut |
|---|---------|--------|
| 1 | Numéro WhatsApp | ✅ Configuré |
| 2 | Jeton GitHub | ✅ Code poussé sur GitHub |
| 3 | Jeton API Cloudflare | ✅ Site déployé |
| 4 | Mot de passe administrateur | ⏳ → création du compte admin du site |
| 5 | Clés CinetPay (APIKEY + SITE_ID) | ⏳ → activation de l'Orange Money réel |
| 6 | Nom de domaine (Nomcheap) | ⏳ → adresse définitive du site |

## 🔑 Créer les jetons — pas à pas (pour référence)

### Jeton GitHub
1. github.com → avatar → **Settings** → **Developer settings**
2. **Personal access tokens** → **Fine-grained tokens** → **Generate new token**
3. Nom `SAMAK deploiement`, 90 days, dépôt **ibasam**, permission **Contents : Read and write**

### Jeton API Cloudflare
1. dash.cloudflare.com → **My Profile** → **API Tokens** → **Create Token** → **Custom Token**
2. Permissions : **Account / Cloudflare Workers / Edit** + **Account / Workers D1 / Edit**
   + **Account / Account Settings / Read**
3. Account Resources : votre compte — TTL 90 jours

## 🚀 Redéployer ou mettre à jour le site

```bash
export CLOUDFLARE_API_TOKEN="votre-jeton-cloudflare"
bash deploiement.sh
```

Le script crée la base si besoin, applique les migrations, compile, publie et configure
les secrets (WhatsApp, JWT, mode démo). Pour basculer sur Orange Money réel plus tard :
ajouter `CINETPAY_APIKEY` et `CINETPAY_SITE_ID` en secrets puis mettre `DEMO_MODE` à `false`.

## 📦 Contenu livré

- `samak/` — le site complet (Vinext + Cloudflare Workers + D1)
- `wordpress-plugin/samak-wp.zip` — le plugin WordPress (contenu, produits, commandes, comptes)
- `deploiement.sh` — le script de mise en ligne
- `samak/GUIDE-MISE-EN-LIGNE.md` — le guide complet
