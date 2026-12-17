# SAMAK — Guide de mise en ligne & paiement Orange Money 🇧🇫

> **Version du 17 décembre 2026 — paiement en ligne par code OTP Orange Money.**
> L'acheteur paie sur le **guichet sécurisé CinetPay** en saisissant son code OTP Orange Money
> (Moov Money et Wave acceptés sur le même guichet) ; la commande est confirmée automatiquement.
> **La commande à la livraison a été supprimée.** WhatsApp reste le canal de coordination,
> de suivi et de support. Ce guide explique **exactement quoi faire, dans quel ordre, et quoi
> fournir** pour mettre le site en ligne et le gérer.

---

## 1. Paiement Orange Money en ligne, suivi sur WhatsApp

- L'acheteur ajoute ses articles au panier, indique son **adresse** et son **numéro de téléphone**,
  puis valide : le site crée un **lien de paiement** et l'ouvre sur le guichet CinetPay.
- Sur le guichet, il choisit **Orange Money** et saisit son **code OTP** — le code est envoyé
  par son opérateur et tapé uniquement sur la page du guichet : **le site ne voit jamais le code**
  (c'est plus sûr pour tout le monde).
- Quand Orange Money valide le paiement, le site reçoit la confirmation, **revérifie le paiement
  côté serveur** (double contrôle anti-fraude) et passe la commande en **« Payée »**.
- Un **bouton WhatsApp** par commande (et un bouton flottant) permet d'écrire à la boutique :
  suivi de livraison, questions, support. Le vendeur gère la livraison depuis
  **Mon compte → Ventes** (« En livraison » avec numéro du livreur, puis « Livrée »).
- **Cas « paiement sans réponse »** : le lien reste réutilisable depuis **Mon compte → Mes commandes**
  (bouton « Payer maintenant ») et l'acheteur peut annuler lui-même une commande non payée
  (le stock revient automatiquement).

## 2. Ce qui est déjà fait (livré)

- **Dépôt GitHub** : <https://github.com/applestorebf-dot/ibasam> (branche `paiement-mobile-money`).
- **ZIP de sauvegarde** (identique au dépôt) : `SAMAK-orange-money-2026-12-17.zip`.
- **Comptes utilisateurs** complets : inscrit/connexion/mot de passe oublié, acheteur/vendeur/modérateur,
  vendeurs avec boutique et IBAN, administration (vérification des vendeurs, remboursements, journal).
- **Marketplace** : acheteurs (panier, commandes, favoris, messages, tickets), vendeurs
  (produits, promotions, ventes), acheteurs-vendeurs (les deux rôles en même temps).
- **Enchères** : mise à prix, incrément, surenchère, vente « à tout de suite » ou à date de fin, acheteur, notifications.
- **Messagerie interne + tickets + modération** intégrés.
- **Paiement Orange Money par code OTP** (guichet CinetPay, aussi Moov/Wave), avec revérification
  serveur, annulation par l'acheteur, relance de paiement, notifications de chaque étape.
- **WhatsApp** : bouton par commande + bouton flottant, numéro configurable.

## 3. Ce qu'il faut de vous (la checklist)

### ① Votre nom de domaine (chez Nomcheap — c'est bien, gardez-le)
- Ex. `maboutique.bf` ou `maboutique.com`.
- Nomcheap = registrar (comme l'annuaire du web) ; l'hébergement sera **gratuit sur Cloudflare**,
  relié au domaine par un simple réglage (§ 12).

### ② Votre numéro WhatsApp (business de préférence)
> ✅ **Reçu et configuré : 226 58 45 16 80**
- Format international sans `+`, ex. `22670000000`.
- Ce numéro apparaît dans les boutons WhatsApp du site.
- Conseil : **WhatsApp Business** (gratuit) : messages d'accueil, catalogue…

### ③ Un compte CinetPay (paiement Orange Money réel)
- Créez un compte marchand sur [cinetpay.com](https://cinetpay.com) (il faut un compte
  professionnel : RCCM ou statut d'entreprise au Burkina ; sinon on peut commencer avec le
  compte de **démonstration** du site).
- Récupérez : **CINETPAY_APIKEY** (clé API) et **CINETPAY_SITE_ID** (identifiant site).
- Configurez dans CinetPay l'URL de notification : `https://VOTRE-DOMAINE.workers.dev/api/payments/notify`.
- Paiement test : numéros sandbox `70XXXXXXX` (Orange) et `65XXXXXXX` (Moov).

### ④ Un compte GitHub + GitHub Desktop (pour recevoir et modifier le code)
- <https://desktop.github.com> (gratuit). Si le dépôt n'apparaît pas : Fichier → Cloner → `applestorebf-dot/ibasam`.

### ⑤ Un compte Cloudflare (hébergement gratuit)
- <https://dash.cloudflare.com/sign-up> avec **la même adresse e-mail que GitHub** (demandé par l'outil d'installation).

### ⑥ Pour vous connecter à mon espace de travail et laisser le programme installer
- **Jetons d'accès** (secrets, à me donner dans la conversation) :
  1. **GitHub Personal Access Token** (fine-grained, sur votre compte GitHub) :
     *Settings → Developer settings → Personal access tokens → Fine-grained tokens → Generate new token* ;
     sélectionner le dépôt `ibasam` ; autorisation **Contents : Read and write** (pousser le code) ;
     durée 90 jours. Collez le token ici.
  2. **Cloudflare API Token** : *My Profile → API Tokens → Create Token → Custom Token* ;
     autorisations **Account / Cloudflare Workers / Edit** et **Account / Account Settings / Read** ;
     portée sur votre compte ; durée 90 jours. Collez le token ici.
- **Un mot de passe admin** (inventez-en un, ex. `SamakAdmin2026!`) que je protégerai avec un sel.

### ⑦ Lancer GitHub Desktop et me le dire
- Le programme veut le lancer (pour rester synchro avec vous et votre permission pour pusher) ;
  il peut afficher un message de sécurité : acceptez.

> Tant que ④⑤⑥⑦ ne sont pas fournis, tout le reste du guide peut être lu et compris.

## 4. Pourquoi Cloudflare plutôt qu'Hostinger mutualisé

- Le SAMAK est une **application moderne (Next.js + Workers + base de données D1)** ;
  l'hébergement mutualisé Hostinger (Apache/PHP/MySQL) **ne peut pas l'exécuter**.
- Cloudflare héberge gratuitement l'application **et** la base de données D1 (10 Go) ;
  Hostinger sert alors uniquement de **registrar** pour votre nom de domaine (réglage § 12).
- Alternative (pas recommandée pour démarrer) : Cloudflare Workers Paid (5 $/mois) si les quotas
  gratuits deviennent limités.

## 5. Comptes et rôles

- **Acheteur** : panier, commandes, favoris, messages, tickets. *(rôle par défaut à l'inscription)*
- **Vendeur** : crée sa boutique ; gère produits, promotions, ventes. *(bouton « Devenir vendeur »)*
- **Admin/Modérateur** : vérifie les vendeurs (badge « Vendeur vérifié »), rembourse les ventes
  annulées, consulte le journal d'audit. *(compte admin créé à l'installation)*
- Un compte peut être **acheteur ET vendeur** (les deux à la fois).

## 6. Modules du site

- Accueil : recherche, catégories, produits en vedette, produits, enchères.
- Panier + **paiement Orange Money par code OTP** (guichet sécurisé), historique des commandes.
- Enchères : l'acheteur mise, suit et achète ; le vendeur peut conclure la vente à tout moment.
- Messagerie interne acheteur ↔ vendeur ; les deux peuvent signaler un message.
- Tickets de support (avec réponses) ; notifications.
- Administration : vérification des vendeurs, remboursements (annulation d'une vente), journal.

## 7. Comment ça marche (architecture)

- **Code** : Next.js (React) → compile en **Cloudflare Workers** (gratuit, rapide, mondial).
- **Base de données** : Cloudflare **D1** (SQLite) — tables : utilisateurs, boutiques, produits,
  promotions, enchères, offres, panier, commandes, messages, tickets, notifications, remboursements, journal.
- **Paiement** : API **CinetPay** (guichet Mobile Money) — le client reçoit un lien de paiement,
  valide avec son **code OTP Orange Money**, le site est notifié et **revérifie** le paiement
  avant de confirmer la commande.
- **Coordination** : WhatsApp (numéro configurable) pour le suivi de livraison et le support.

## 8. Ce que l'admin peut faire

- Vérifier un vendeur (badge), le suspendre, rembourser une vente, voir les commandes et
  litiges, écrire des annonces, suivre les statistiques et le journal d'audit.
- **Gérer les paiements** : consulter les commandes, relancer ou annuler une commande non payée
  (le stock revient), suivre les paiements et notifier l'acheteur par WhatsApp.

## 9. Commandes à faire tourner (pour référence)

```bash
npm install                 # installer les dépendances
npm run build               # compiler le site
npm run db:migrate          # appliquer la base de données
npm run deploy              # mettre en ligne (après connexion Cloudflare)
```

## 10. Les fichiers livrés

- Code complet du site (dépôt Git + ZIP de sauvegarde).
- Base de données (schéma + migrations + quelques produits de démonstration).
- Guide en français (ce document).
- Outils d'installation (paramètres des sites, thème WordPress, connexion des comptes).

## 11. Vocabulaire

- **Registrar** : où l'on achète le nom de domaine (Nomcheap, OVH…).
- **DNS** : l'annuaire qui relie le domaine au serveur.
- **API / Token** : clés de connexion entre services (comme un mot de passe spécial).
- **D1** : base de données SQLite dans Cloudflare (10 Go gratuites).
- **OTP** : code à usage unique envoyé par l'opérateur mobile (Orange Money) pour valider un paiement.
- **CinetPay** : agrégateur de paiement Mobile Money ; son **guichet** est la page sécurisée où
  l'acheteur saisit son code OTP.

---

## 12. Installation pas à pas (à faire quand les clés sont prêtes)

1. Créer la base D1 (gratuite) et noter son **database_id**.
2. Copier ce `database_id` dans `samak/vite.config.ts` (près de `database_id: "local-samak"`).
3. Appliquer la base : `wrangler d1 execute samak-db --remote --file=drizzle/0000_samak.sql` **puis** `wrangler d1 execute samak-db --remote --file=drizzle/0001_site_settings.sql`.
4. Créer les secrets :
   - `wrangler secret put ADMIN_PASSWORD` (coller le mot de passe admin).
   - `wrangler secret put WHATSAPP_NUMBER` (ex. `22670000000`).
   - `wrangler secret put CINETPAY_APIKEY` (clé marchande CinetPay).
   - `wrangler secret put CINETPAY_SITE_ID` (identifiant site CinetPay).
   - `wrangler secret put JWT_SECRET` (une phrase secrète quelconque).
5. Compiler : `npm run build`.
6. Connecter Cloudflare : `npx wrangler login`.
7. Publier : `npm run deploy`.
8. Aller dans Cloudflare → Workers & Pages → *samak* → Settings → Domains & Routes → Add → Custom Domain → `www.votre-domaine.bf`.
9. Chez Nomcheap → Domain List → Manage → Nameservers → *Custom DNS* → `alice.ns.cloudflare.com` / `bob.ns.cloudflare.com` (Cloudflare vous donnera ses deux noms).
10. Configurer dans CinetPay l'URL de notification : `https://www.votre-domaine.bf/api/payments/notify`.
11. Tester : inscription → produit → panier → paiement Orange Money test → commande confirmée → WhatsApp.

## 13. Pages et parcours (audit produit)

- **Acheteur** : s'inscrit → cherche → panier → commande → **paie par code OTP** → « Mes commandes »
  (statut, « Payer maintenant » si besoin, « Contacter la boutique » WhatsApp) → avis.
- **Vendeur** : « Devenir vendeur » → sa boutique → « Vendre » (produit/vente aux enchères) →
  reçoit les commandes → « Ventes » (suivi livraison → « Livrée ») → gagne en visibilité.
- **Admin** : se connecte → vérifie les vendeurs (badge) → rembourse les ventes annulées → lit le journal.

## 14. Expérience vendeur

- Création de boutique, ajout de produit (photo, prix, stock, description), promotions,
  enchères (mise à prix, incrément, date de fin), ventes en direct, **suivi des commandes**
  (« En livraison » avec numéro du livreur → « Livrée »), messagerie avec les acheteurs.

## 15. Expérience acheteur

- Accueil clair, recherche par catégorie/prix/vendeur, fiche produit, **achat immédiat avec
  paiement Orange Money sécurisé (code OTP)**, mise aux enchères, messagerie avec le vendeur,
  support par tickets, **suivi de commande + contact WhatsApp**, notifications, favoris, avis.

## 16. Enchères (principe)

- Un vendeur met un produit aux enchères avec mise à prix, incrément et date de fin.
- Les acheteurs surenchérissent ; à la fin, le plus haut offre achète.
- Le vendeur peut conclure la vente à tout moment (bouton « Acheter maintenant »).
- Anti-fraude : même devise, montant ≥ mise à prix, incrément respecté, enchère terminée, produit non acheté.

## 17. Paiement et sécurité (le cœur)

### Cycle de vie d'une commande
```
En attente de paiement → Payée → En livraison → Livrée
        ↓                    ↓
   Échec du paiement      Annulée (remboursée, stock remis en vente)
```

### Double contrôle du paiement
1. Le guichet CinetPay notifie le site (« webhook ») : le site **revérifie** le paiement
   directement auprès de CinetPay (`/payment/check`) — personne ne peut envoyer une fausse confirmation.
2. Le montant vérifié doit correspondre à la commande ; une confirmation est envoyée **une seule fois**.

### Vos garanties de sécurité
- Le **code OTP est saisi uniquement sur le guichet sécurisé** de l'opérateur/agrégateur :
  le site ne le voit jamais.
- TLS/HTTPS partout, mots de passe protégés (hachage), journal d'audit, pare-feu applicatif,
  limitation des requêtes, double vérification des paiements.
- L'acheteur peut **annuler une commande non payée** (le stock revient) ou **demander un remboursement**.
- Le vendeur ne peut pas se marquer lui-même « Livrée » avec la commande d'un client
  (protection anti-fraude) — seul l'avancement de livraison est ouvert au vendeur.
- Uniquement ce qui est nécessaire est enregistré ; le numéro de téléphone sert à la livraison
  et n'est pas exposé publiquement.

## 18. Limites du compte gratuit Cloudflare (et comment on les gère)

- **100 000 requêtes/jour**, **1 000 requêtes/minute**, **1 Go de stockage**, **10 Go de base D1**.
- En cas de montée en charge : Cloudflare Workers Paid (5 $/mois) ou VPS (10–20 $/mois) ;
  le code ne change pas, seul le forfait évolue.

## 19. Coûts (à comparer)

- **Nomcheap (indispensable)** : ~10–15 $/an pour un `.com`, ~35–60 $/an pour un `.bf`.
- **Cloudflare (hébergement)** : gratuit ; Workers Paid = 5 $/mois si besoin.
- **CinetPay (paiement Orange Money)** : commission par transaction (~3 %, à vérifier sur cinetpay.com)
  — pas d'abonnement.
- **Total ≈ 10–60 $/an** pour démarrer (sans les commissions de paiement).

## 20. Votre autonomie après installation

- Modifier les textes, la structure et le contenu : **il suffit de me le dire** (« ajoute une
  page Contact », « change le slogan »).
- Ajouter des comptes : soit depuis le site (boutons « Devenir vendeur » / inscription), soit
  depuis l'espace admin.
- Ajouter un moyen de paiement : le guichet CinetPay accepte déjà Orange Money, Moov Money et
  Wave ; pour d'autres moyens (carte, virement), il suffit de l'activer dans votre compte CinetPay.
- Mettre en ligne : `npm run deploy` (ou me le demander).

## 21. Pourquoi cette technique (et pas « un thème WordPress à 50 $ »)

- Hébergement **gratuit et mondial** (Cloudflare), pas de serveur à gérer.
- Base de données **gratuite et intégrée** (D1), pas de MySQL à installer.
- **Rapide, sécurisé, évolutif** : les mises à jour coûtent quelques secondes.
- Le code vous appartient (GitHub + ZIP), modifiable par n'importe quel développeur.

## 22. Les 12 points de vigilance (pour ne pas se faire avoir)

1. **L'hébergement** : mutualisé = bloqué ; Cloudflare Workers = ok.
2. **Le nom de domaine** : c'est le registrar (Nomcheap), pas l'hébergeur.
3. **Le code du site** : vous devez le posséder (GitHub + ZIP fournis) — pas de « loueur ».
4. **Le paiement** : guichet sécurisé + double contrôle serveur (OK ici) ; ne jamais valider
   une commande sur la seule foi d'un message WhatsApp.
5. **La base de données** : une seule base (D1) + les sauvegardes automatiques Cloudflare ;
   faites un export régulier (`wrangler d1 export`).
6. **Le certificat SSL** : automatique et gratuit dans Cloudflare ; vérifier le cadenas.
7. **Les comptes** : protégés par mots de passe hachés ; changez le mot de passe admin fourni.
8. **Les images** : pas de surcoût caché ici (stockage Cloudflare inclus).
9. **Les transactions** : paiements par OTP Orange Money ; pas de gestionnaire de mot de passe caché.
10. **Le support** : vous avez le code + ce guide + le dépôt GitHub + mon assistance.
11. **Les sauvegardes** : automatiques dans Cloudflare ; **gardez le ZIP** en lieu sûr.
12. **Les e-mails** : aucun service d'e-mail intégré ; les notifications sont dans le site (+ WhatsApp).

## 23. Tests de recette (avant ouverture)

1. Deux navigateurs : un acheteur, un vendeur.
2. Le vendeur crée sa boutique et met deux produits (immédiat + enchère).
3. L'acheteur cherche, achète le produit immédiat → **essaie le paiement démo** → commande « Payée ».
4. Testez une enchère (deux acheteurs) et une vente « à tout de suite ».
5. Échangez des messages acheteur ↔ vendeur.
6. Créez un ticket de support et répondez-y.
7. En admin : vérifiez le vendeur, testez un remboursement, consultez le journal.
8. Testez le parcours réel Orange Money avec un petit montant et le numéro test CinetPay.
9. Testez le bouton WhatsApp de chaque commande et le bouton flottant.
10. Testez « Payer maintenant » (relance) et l'annulation d'une commande non payée.

## 24. Suite de la collaboration (mode d'emploi)

- **Ce que je fais** : modifications demandées, mise en ligne, connecteurs, sécurité, thème WordPress.
- **Ce que vous faites** : me le dire simplement (« ajoute une page Contact », « change la couleur
  en bleu », « ajoute un paiement par carte ») — et garder vos clés (Nomcheap, GitHub, Cloudflare,
  CinetPay) en sécurité.
- **Vos avantages** : la rapidité, le coût (gratuit), la sécurité, la liberté (vous possédez tout),
  et l'évolutivité (on peut ajouter des modules).

## 25. Feuille de route

1. ~~Créer la base de données et l'administrateur~~ ✓ (fait — brique 3)
2. ~~Créer la page d'accueil et les comptes~~ ✓ (fait — brique 2)
3. ~~Module acheteur~~ ✓ (fait — brique 4)
4. ~~Module vendeur~~ ✓ (fait — brique 5)
5. ~~Enchères~~ ✓ (fait — brique 6)
6. ~~Messagerie + tickets + modération~~ ✓ (fait — brique 7)
7. ~~Paiement en ligne Orange Money par code OTP~~ ✓ (fait — brique 8)
8. **Mise en ligne** (votre domaine + Cloudflare + CinetPay réel) — en cours.
9. Thème WordPress + connexion des comptes.
10. Optimisation SEO, images, navigation, sécurité renforcée.
11. Tâches complémentaires (paiement carte, livraison, facturation) : à votre demande.

## 26. Problèmes fréquents

- **`wrangler: command not found`** : redémarrer le terminal, ou lancer `npx wrangler`.
- **Base vide après modification** : `npm run db:migrate` à relancer ; vérifier le `database_id`.
- **Erreur 401/403** : se reconnecter (`npx wrangler login`) ; vérifier les secrets.
- **Domaine qui ne répond pas** : attendre la propagation DNS (jusqu'à 24 h) ; vérifier le *Custom Domain*.
- **L'acheteur ne reçoit pas de lien de paiement** : vérifier `CINETPAY_APIKEY` / `CINETPAY_SITE_ID`
  et les montants (multiples de 5 F CFA exigés par l'opérateur).
- **La commande reste « En attente de paiement »** : vérifier l'URL de notification configurée
  dans CinetPay ; l'acheteur peut aussi cliquer « Payer maintenant » pour relancer.

## 27. Si on doit démarrer à zéro (reprise)

1. Créer le compte Cloudflare et Nomcheap (10 min).
2. Créer la base D1 et l'admin (5 min).
3. Appliquer la base (5 min).
4. Compiler et publier (10 min).
5. Relier le domaine (15 min).
6. Tests de recette (30 min).
7. Ouverture 🎉.

## 28. Ce que vous devez faire VRAIMENT (seulement ça)

1. Me donner : nom de domaine, numéro WhatsApp, clés CinetPay (quand vous les avez),
   jetons GitHub + Cloudflare, mot de passe admin, et lancer GitHub Desktop.
2. Garder précieusement : vos mots de passe, votre ZIP, ce guide.
3. Me dire simplement ce que vous voulez changer — je m'occupe du reste.

## 29. Résumé (les 10 chiffres à retenir)

| 0 $ | coût d'hébergement |
| 10–60 $/an | nom de domaine |
| ~3 % | commission CinetPay par paiement |
| 100 000 requêtes/jour | quota Cloudflare gratuit |
| 1 000 requêtes/minute | idem |
| 10 Go | base de données gratuite (D1) |
| 5 $/mois | si passage à Cloudflare Workers Paid |
| 17 min | temps d'installation une fois les clés prêtes |
| 5 min | pour ajouter une fonctionnalité |
| ∞ | possibilités d'évolution |

## 30. Proverbes pour conclure

- « Petit à petit, l'oiseau fait son nid. » — Chaque brique ajoutée rend le site plus solide.
- « On ne fait pas l'omelette sans casser les œufs. » — Chaque erreur corrigée est une leçon.
- « La force du collectif est la réussite de chacun. » — Acheteurs, vendeurs et admin réussissent ensemble.

---

## 31. Glossaire technique (pour comprendre les développeurs)

- **Frontend / Backend** : devant (interface) / derrière (logique et données).
- **API** : langage commun entre deux programmes (ex. le site ↔ CinetPay).
- **Webhook** : message automatique d'un service vers le site (ex. « paiement reçu »).
- **Token / API key** : clé de connexion entre services.
- **Base de données** : classeur géant où tout est enregistré (ici : D1).
- **DNS** : l'annuaire qui relie le domaine au serveur.
- **CDN** : réseau de serveurs rapides (Cloudflare en est un).
- **SSL/TLS** : le cadenas qui chiffre les échanges (HTTPS).
- **Dépôt Git** : l'historique du code (GitHub).
- **Clone** : une copie locale du dépôt.
- **Commit** : une sauvegarde commentée du code.
- **Branc**he (branche) : une version parallèle du code (ici : `paiement-mobile-money`).
- **Worker** : un mini-programme qui tourne dans le cloud (Cloudflare Workers).
- **D1** : la base de données SQLite de Cloudflare.
- **Wrangler** : la télécommande de Cloudflare (installer, publier, gérer).
- **OTP** : code à usage unique (« one-time password ») pour valider un paiement.
- **Enchère / mise à prix / surenchère** : vente aux enchères, prix de départ, nouvelle offre.
- **Remboursement** : rendre l'argent quand une vente est annulée.

## 32. Outils d'autonomie (à installer dans WordPress)

1. **Thème WordPress de gestion du site** : changez les textes, les couleurs, les images ;
   connectez les comptes et les moyens de paiement ; mettez en ligne.
2. **Guide** : ce document (vous pouvez l'éditer dans WordPress).
3. **Cloner le dépôt** : *Fichier → Cloner* dans GitHub Desktop.
4. **Lancer l'installation** : bouton « Lancer l'installation » (connecte Cloudflare, crée la base D1).
5. **Lancer le programme** : bouton « Lancer le programme » (reste à jour avec vous).
6. **Le programme** : reste ouvert pour rester synchro avec vous et votre permission.

## 33. Plugin WordPress « SAMAK — Gestion du site » (v2)

Gérez votre site SAMAK **entièrement depuis WordPress** : contenu, produits, commandes Orange Money
et comptes utilisateurs.

### Installation (une seule fois)
1. WordPress → *Extensions* → *Ajouter* → *Téléverser l'extension* → choisir `wordpress-plugin/samak-wp.zip`
   → *Installer maintenant* → *Activer*. (Sinon : copier `samak-wp.php` dans `wp-content/plugins/`.)
2. Menu *SAMAK* → *Réglages* : adresse du site SAMAK (ex. `https://www.votre-domaine.bf`),
   e-mail + mot de passe d'un compte **administrateur SAMAK** → *Tester la connexion et enregistrer*.

### Les 5 pages du menu SAMAK
| Page | Ce que vous y faites |
|---|---|
| **Contenu du site** | Nom, slogan, titre/texte d'accueil, bandeau, catégories, couleur, logo, pied de page |
| **Produits** | Créer (avec boutique), modifier, suspendre/activer, retirer — tout le catalogue |
| **Commandes** | Suivre les paiements Orange Money, renvoyer le lien de paiement, marquer « En livraison » (avec numéro du livreur) puis « Livrée », annuler, rembourser |
| **Comptes** | Créer des comptes (acheteur/vendeur/modérateur/admin), changer les rôles, afficher le badge « Vérifié » |
| **Réglages** | Connecter le plugin au site SAMAK |

Les changements sont **immédiats** sur le site (rechargez la page pour les voir).

### Cycle de vie des commandes (rappel)
```
En attente de paiement → Payée → En livraison → Livrée
        ↓                    ↓
   Échec du paiement      Annulée (stock remis en vente)
```

### Notes de sécurité
- Le plugin utilise l'API officielle du site avec un compte administrateur — aucune base de données
  partagée, tout passe par les mêmes contrôles (rôles, journal d'audit, contrôle d'origine).
- Un administrateur ne peut pas rétrograder son propre compte.
- Conservez vos identifiants dans *Réglages* ; ils ne sont visibles que par les administrateurs WordPress.
