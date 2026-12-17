# SAMAK — Guide de mise en ligne & Mobile Money 🇧🇫

Ce guide explique **ce qui a été fait**, **comment le tester**, et **les 3 comptes à créer
pour mettre le site en ligne avec les paiements Mobile Money** (Orange Money, Moov Money,
Wave, cartes).

---

## ✅ Ce qui a été fait dans cette version

### 1. Paiement Mobile Money réel (CinetPay)
- L'achat quitte le mode « simulation » : le bouton devient **« Payer · Mobile Money »**.
- Le client est redirigé vers le **guichet sécurisé CinetPay** (Orange Money, Moov Money,
  Wave, Visa/Mastercard) et revient sur le site après paiement.
- **Sécurité** : le site ne fait jamais confiance au navigateur. Chaque paiement est
  vérifié **côté serveur** directement auprès de CinetPay avant de marquer la commande payée.
- Statuts des commandes : `En attente de paiement` → `Payée`, `Paiement échoué` ou `Annulée`.
- En cas d'échec : le stock est **restauré** et le panier est conservé pour réessayer.
- En cas d'abandon : l'ancienne commande en attente est annulée automatiquement
  (pas de stock bloqué, pas de double commande).
- Le **mode démo** est conservé (`DEMO_MODE=true`) : « Simuler le paiement », aucun débit.

### 2. Prix en FCFA (F CFA) partout
- Catalogue, panier, fiches article, formulaires vendeur, export CSV : tout est en FCFA.
- L'interrupteur de devise en bas de page permet toujours d'afficher en EUR.

### 3. Comptes utilisateurs (déjà présents, vérifiés en mode réel)
- Inscription / connexion / déconnexion, mots de passe hachés (PBKDF2).
- Rôles : acheteur, vendeur, administrateur, modérateur.
- Espace vendeur (annonces, commandes, offres), espace admin, messagerie, avis, favoris.

### 4. Catalogue de démonstration
- 44 articles fictifs s'affichent même en mode réel pour que le site ne soit pas vide au
  lancement. À remplacer progressivement par **tes vrais produits** (espace vendeur),
  ou supprimables depuis l'espace admin.

### ✅ Tests exécutés (tous passés)
| Scénario | Résultat |
|---|---|
| Achat complet + paiement accepté | Commande `paid`, stock décrémenté, panier vidé |
| Paiement refusé | Commande `failed_payment`, stock restauré |
| Abandon de paiement | Ancienne commande `cancelled` automatiquement |
| Double notification de paiement | Idempotent — aucune duplication |
| Montants | Bien arrondis au multiple de 5 exigé par CinetPay (XOF) |

---

## 🚀 Mise en ligne : 3 comptes gratuits à créer (je fais le reste)

### Pourquoi pas l'hébergement mutualisé Hostinger ?
Ton offre mutualisée Hostinger fait très bien tourner **WordPress/PHP**, mais **pas** les
applications modernes comme SAMAK (technologie Cloudflare Workers + base D1). La bonne
nouvelle : **l'hébergement de cette application est gratuit sur Cloudflare**, et ton
**nom de domaine Hostinger s'y connecte parfaitement** (voir étape 3 bis).
Si un jour tu veux absolument tout héberger chez Hostinger, il faudra leur offre **VPS**
(serveur complet) — plus cher et plus d'entretien ; on pourra le faire si tu le souhaites.

### ① Compte Cloudflare (gratuit) — hébergement du site
1. Va sur **https://dash.cloudflare.com/sign-up** et crée un compte.
2. Dans ce compte : **Workers & Pages** → bouton **Create** → onglet **Workers** →
   n'importe quel nom → **Deploy** (on écrasera ce brouillon ensuite).
3. Crée un jeton d'API : avatar → **My Profile** → **API Tokens** → **Create Token** →
   modèle **Edit Cloudflare Workers** → dans *Zone Resources* : *Include* → **All zones**
   (ou ton domaine) → **Continue to summary** → **Create Token**.
4. **Copie le jeton et envoie-le-moi** (il commence par un long mélange de lettres/chiffres).
   → Je déploie le site, la base de données et les paiements depuis ici.

### ② Compte CinetPay (gratuit) — encaissement Mobile Money
1. Va sur **https://cinetpay.com** → **Créer un compte marchand** (« S'inscrire »).
2. Dans le tableau de bord : menu **Intégration** → copie ta **APIKEY**.
3. Crée un **Service** (« Mes services » → nouveau service) → copie le **Site ID** (nombre).
4. Envoie-moi **APIKEY + Site ID** :
   - En **test (bac à sable)** d'abord : on valide tout ensemble sans argent réel
     (numéros de test Orange : `70XXXXXXX`, Moov : `65XXXXXXX`).
   - Puis **production** : CinetPay demandera l'**IFU**, le **RCCM** et une pièce d'identité
     du responsable (délai de validation de quelques jours).
5. Je configure l'URL de notification automatiquement (`https://ton-site/api/payments/notify`).

### ③ Jeton GitHub (PAT) — pour que je pousse les modifications dans ton dépôt
1. Va sur **https://github.com/settings/tokens?type=beta** → **Generate new token**.
2. *Token name* : `samak-agent` ; *Expiration* : 90 jours (ou No expiration).
3. *Repository access* → **Only select repositories** → **ibasam**.
4. *Permissions* → **Contents** → *Access* : **Read and write**.
5. **Generate token** → copie-le (commence par `github_pat_...`) et envoie-le-moi.
6. *(Sécurité : tu pourras le révoquer à tout moment sur la même page.)*

> En attendant ce jeton, tu peux aussi appliquer le **ZIP fourni** dans ton dossier local
> et pousser via **GitHub Desktop** (tout le code modifié y est).

### ③ bis — Ton nom de domaine Hostinger (quand tu en as un)
- Option recommandée : chez Hostinger, **changer les nameservers** du domaine vers ceux
  fournis par Cloudflare, puis j'ajoute le domaine au site (HTTPS inclus, gratuit).
- Alternative : garder la DNS Hostinger et faire un simple **CNAME** vers le site Cloudflare.

---

## 🧭 Comment tester dès maintenant (aperçu en direct)
Le serveur de test tourne dans l'espace de travail :
- **Le site** : ouvre l'aperçu du port **8787**.
- **Le guichet de paiement simulé** : l'aperçu du port **9099** s'ouvre quand tu cliques
  sur « Payer · Mobile Money » (en production, cette page est celle de CinetPay).
- Parcours à essayer : créer un compte → ajouter au panier → **Payer · Mobile Money** →
  choisir Orange Money/Moov/Wave → **Payer maintenant (test)** → retour sur le site →
  la commande passe à « Payée » dans *Mon compte*.
- Le bouton « Simuler un échec » du guichet montre le parcours en cas de refus.

---

## 🛠️ Modifier le site à volonté — où chercher ?
| Ce que tu veux changer | Fichier |
|---|---|
| Textes de la page d'accueil, sections | `app/page.tsx` |
| Couleurs, polices, styles | `app/globals.css` |
| Nom du site (onglet du navigateur, référencement) | `app/layout.tsx` |
| Produits de démonstration | `lib/catalog.ts` (tableau `entries`) |
| Devises, libellés de statuts | `lib/client.ts` |
| Panier, compte, espaces vendeur/admin | `components/panels.tsx`, `components/manage.tsx` |
| Logique serveur (comptes, commandes, paiements) | `lib/api.ts` |
| Schéma de la base de données | `drizzle/0000_samak.sql` |

Pour tester en local sur ton PC : Node 22, puis `npm install`, `npm run build`, `npm start`.

---

## 🗺️ Feuille de route — la suite, étape par étape
1. **Déploiement** Cloudflare + connexion du domaine Hostinger *(dès que j'ai le jeton)*
2. **CinetPay** : tests en bac à sable → passage en production (IFU/RCCM)
3. **E-mails** : vérification d'adresse et mot de passe oublié (service Brevo gratuit)
4. **Identité** : logo, couleurs, textes personnalisés, mentions légales, CGV
5. **Catalogue réel** : tes produits, tes boutiques, tes prix
6. **Livraisons** : partenaires de livraison + suivi réel (aujourd'hui « démo »)
7. **Versements vendeurs** (mass payout CinetPay) — quand la marketplace grossira

---

*Fait avec soin pour SAMAK. Une question ? Demande-moi !*
