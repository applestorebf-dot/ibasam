# SAMAK — État de la mise en ligne

*Dernière mise à jour : 17 décembre 2026*

## ✅ Ce qui est prêt

- Code complet et testé — branche `paiement-mobile-money` (inscription, achats Orange Money
  par code OTP, enchères, messagerie, plugin WordPress v2 — tout est testé de bout en bout).
- **Numéro WhatsApp configuré : 226 58 45 16 80** (boutons de contact et de suivi).
- Base de données prête : `drizzle/0000_samak.sql` + `drizzle/0001_site_settings.sql`.
- Guide complet : `samak/GUIDE-MISE-EN-LIGNE.md` (§ 12 = déploiement).

## ⏳ Ce qu'il reste à fournir (3 éléments)

| # | Élément | Statut |
|---|---------|--------|
| 1 | Numéro WhatsApp | ✅ Reçu — 226 58 45 16 80 |
| 2 | Jeton GitHub (fine-grained, Contents Read/Write) | ✅ Reçu — code poussé sur GitHub |
| 3 | Jeton API Cloudflare | ✅ Reçu — ⚠️ ajouter la permission **Workers D1 : Edit** (voir ci-dessous) |
| 4 | Mot de passe administrateur (à inventer, 12 caractères ou +) | ⏳ |
| 5 | Clés CinetPay (APIKEY + SITE_ID) | ⏳ — peut attendre : le site démarre en mode démo sans elles |

## 🚀 Prêt à démarrer — `bash deploiement.sh` (≈ 3 minutes)
Un script automatise toute la mise en ligne (création de la base, migrations, publication,
numéro WhatsApp configuré). Quand le jeton est complété + le mot de passe admin envoyé :
je le lance et le site est en ligne.

## 🚀 Détail de ce qui sera fait

1. Création de la base D1 Cloudflare (gratuite) + récupération du `database_id`
2. Application des deux migrations SQL
3. Configuration des secrets : `ADMIN_PASSWORD`, `WHATSAPP_NUMBER=22658451680`, `JWT_SECRET`,
   puis `CINETPAY_APIKEY` / `CINETPAY_SITE_ID` quand vous les aurez
4. Compilation et publication (`npm run build` → `wrangler deploy`)
5. Liaison du domaine Nomcheap via Cloudflare (nameservers)
6. Tests de recette en ligne → **site livré** 🎉

## 🔑 Créer les jetons — pas à pas

### Jeton GitHub (5 minutes)
1. Connectez-vous sur **github.com** avec votre compte.
2. Votre **avatar** (en haut à droite) → **Settings**.
3. Menu de gauche, tout en bas : **Developer settings**.
4. **Personal access tokens** → **Fine-grained tokens** → **Generate new token**.
5. Nom : `SAMAK deploiement` — Durée : **90 days**.
6. **Repository access** → *Only select repositories* → **ibasam**.
7. **Permissions** → Repository permissions → **Contents : Read and write**.
8. **Generate token** → copiez le token (`github_pat_…`) et collez-le dans la conversation.

### Jeton API Cloudflare (5 minutes)
1. Connectez-vous sur **dash.cloudflare.com**.
2. En haut à droite : **My Profile** → **API Tokens** → **Create Token**.
3. **Custom Token** → **Get started** — Nom : `SAMAK deploiement`.
4. Permissions : **Account / Cloudflare Workers / Edit** et **Account / Account Settings / Read**.
5. Account Resources : *Include* → votre compte — TTL : 90 jours.
6. **Continue to summary** → **Create Token** → copiez-le et collez-le dans la conversation.

### ⚠️ Compléter le jeton Cloudflare (2 minutes)
Le jeton reçu sait déployer le site mais il lui manque la permission de la base de données :
1. dash.cloudflare.com → **My Profile** → **API Tokens**
2. Sur « SAMAK deploiement » → **Edit**
3. *Permissions* → **Add** → **Account / Workers D1 / Edit**
4. **Continue to summary** → **Save** — le jeton reste le même, inutile de le renvoyer !

### Mot de passe administrateur
Inventez-en un (12 caractères ou plus) et envoyez-le-moi : c'est votre clé d'administration
du site, je le protège avec un sel avant de le configurer.

> 🔒 Les jetons servent uniquement à publier VOTRE site sur VOTRE compte. Vous pourrez les
> révoquer à tout moment depuis les mêmes pages (GitHub / Cloudflare).
