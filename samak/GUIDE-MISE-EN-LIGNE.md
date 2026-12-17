# SAMAK — Guide de mise en ligne & paiement à la livraison 🇧🇫

Ce guide explique **ce qui a été fait**, **comment le tester**, et **les 3 éléments à me
fournir pour mettre le site en ligne** avec le paiement à la livraison via WhatsApp.

---

## ✅ Ce qui a été fait dans cette version

### 1. Paiement à la livraison, coordonné sur WhatsApp
- Le bouton d'achat devient **« Commander · payer à la livraison »**.
- Après la commande, un **lien WhatsApp** s'ouvre avec un message déjà rédigé :
  numéro de commande, articles, total en F CFA, adresse de livraison, nom de l'acheteur.
- L'acheteur paie **en espèces au livreur**, à la réception du colis.
- Un **bouton WhatsApp vert** flottant permet aussi d'écrire à la boutique depuis
  n'importe quelle page du site.

### 2. Suivi de la commande jusqu'à la livraison
Chaque commande suit 4 étapes visibles par l'acheteur (jauge dans *Mon compte*) :

| Étape | Qui la fait | Notification |
|---|---|---|
| **Commande reçue** | l'acheteur passe commande | le(s) vendeur(s) sont prévenus |
| **Confirmée** | le vendeur (ou l'admin) | l'acheteur est prévenu |
| **En cours de livraison** | le vendeur (peut indiquer le téléphone du livreur) | l'acheteur est prévenu |
| **Livrée · payée** | le vendeur, après encaissement des espèces | l'acheteur est prévenu |

- L'acheteur peut **annuler lui-même** sa commande tant qu'elle n'est pas confirmée
  (le stock est automatiquement restoré).
- Seuls les vendeurs concernés et les administrateurs font avancer le suivi —
  l'acheteur ne peut pas marquer sa propre commande comme livrée (vérifié ✓).

### 3. Prix en FCFA (F CFA) partout
Catalogue, panier, fiches article, formulaires vendeur, export CSV.

### 4. Comptes utilisateurs
Inscription / connexion / rôles (acheteur, vendeur, admin, modérateur), espaces vendeur
et admin, messagerie, avis, favoris — tout fonctionne en mode réel.

### 5. Mobile Money (Orange Money, Moov, Wave…) : prêt, en veille 🕐
L'intégration **CinetPay** (guichet Mobile Money + cartes, vérification de paiement
côté serveur, sécurité complète) est **entièrement codée et testée**. Elle s'active
automatiquement dès que les clés CinetPay sont fournies (voir feuille de route).
Le paiement à la livraison reste prioritaire tant que le numéro WhatsApp est configuré.

### 6. Catalogue de démonstration
44 articles fictifs pour que le site ne soit pas vide au lancement (à remplacer par
tes produits, ou supprimables depuis l'espace admin).

### ✅ Tests exécutés (tous passés)
| Scénario | Résultat |
|---|---|
| Commande → lien WhatsApp avec message complet | ✓ |
| Suivi complet : reçue → confirmée → en livraison → livrée & payée | ✓ |
| Notification à chaque étape pour l'acheteur | ✓ |
| Acheteur : annulation d'une commande non confirmée + stock restoré | ✓ |
| Acheteur ne peut pas frauder (marquer « livrée » refusé) | ✓ |
| Vendeur : publication d'article + gestion des commandes | ✓ |
| Renouvellement du lien WhatsApp sans doublonner la commande | ✓ |
| Achat avec guichet Mobile Money (CinetPay simulé) : accepté / refusé / abandon | ✓ |

---

## 🚀 Mise en ligne : 3 éléments à me fournir (gratuits)

### Pourquoi pas l'hébergement mutualisé Hostinger ?
Ton offre mutualisée Hostinger fait très bien tourner **WordPress/PHP**, mais **pas** les
applications modernes comme SAMAK (technologie Cloudflare Workers + base D1). La bonne
nouvelle : **l'hébergement de cette application est gratuit sur Cloudflare**, et ton
**nom de domaine Hostinger s'y connecte parfaitement** (voir plus bas).

### ① Compte Cloudflare (gratuit) — hébergement du site
1. Va sur **https://dash.cloudflare.com/sign-up** et crée un compte.
2. Crée un jeton d'API : avatar → **My Profile** → **API Tokens** → **Create Token** →
   modèle **Edit Cloudflare Workers** → *Zone Resources* : **All zones** → **Create Token**.
3. **Copie le jeton et envoie-le-moi** → je déploie le site et la base de données.

### ② Ton numéro WhatsApp (business de préférence)
- Envoie-moi le numéro sur lequel tu recevras les commandes,
  au format international sans « + » (ex. **226701234567** pour un +226 70 12 34 56).
- C'est ce numéro qui apparaîtra dans les liens WhatsApp du site.
- Conseil : utilise un **WhatsApp Business** (gratuit) : messages d'accueil, catalogue…

### ③ Jeton GitHub (PAT) — pour que je pousse les modifications dans ton dépôt
1. Va sur **https://github.com/settings/tokens?type=beta** → **Generate new token**.
2. *Token name* : `samak-agent` ; *Expiration* : 90 jours.
3. *Repository access* → **Only select repositories** → **ibasam**.
4. *Permissions* → **Contents** → **Read and write** → **Generate token**.
5. Envoie-le-moi (il commence par `github_pat_...`). Tu pourras le révoquer à tout moment.

> En attendant, le **ZIP fourni** contient tout le code : tu peux le décompresser dans
> ton dossier local et pousser via **GitHub Desktop**.

### Ton nom de domaine Hostinger (quand tu en as un)
- Recommandé : chez Hostinger, **changer les nameservers** du domaine vers ceux fournis
  par Cloudflare (HTTPS inclus, gratuit).
- Alternative : garder la DNS Hostinger avec un simple **CNAME** vers le site Cloudflare.

---

## 🧭 Tester dès maintenant (aperçu en direct)
- **L'aperçu du port 8787** : le site complet.
- Parcours à essayer : créer un compte → ajouter au panier → **Commander · payer à la
  livraison** → **Confirmer sur WhatsApp** → le message est déjà rédigé.
- *Mon compte → Commandes* : la jauge de suivi, le bouton WhatsApp et l'annulation.
- Astuce : crée-toi aussi un **compte vendeur** pour voir les boutons
  « Confirmer la commande », « Marquer en livraison », « Livrée & payée ».

---

## 🛠️ Modifier le site à volonté — où chercher ?
| Ce que tu veux changer | Fichier |
|---|---|
| Textes de la page d'accueil | `app/page.tsx` |
| Couleurs, polices, styles (bouton WhatsApp…) | `app/globals.css` |
| Nom du site (onglet du navigateur) | `app/layout.tsx` |
| Produits de démonstration | `lib/catalog.ts` |
| Libellés (statuts de commande, devises) | `lib/client.ts` |
| Panier, compte, espaces vendeur/admin | `components/panels.tsx`, `components/manage.tsx` |
| Logique serveur (commandes, paiements, suivi) | `lib/api.ts` |
| Numéro WhatsApp (variable `WHATSAPP_NUMBER`) | configuration au déploiement |
| Base de données | `drizzle/0000_samak.sql` |

---

## 🗺️ Feuille de route — la suite, étape par étape
1. **Déploiement** Cloudflare + connexion du domaine Hostinger *(dès que j'ai le jeton)*
2. **Numéro WhatsApp réel** configuré + tests en vrai
3. **E-mails** : vérification d'adresse et mot de passe oublié (service Brevo gratuit)
4. **Identité** : logo, couleurs, textes personnalisés, mentions légales, CGV
5. **Catalogue réel** : tes produits, tes boutiques, tes prix
6. **Mobile Money (CinetPay)** : activation quand tu auras un compte marchand
   (Orange Money, Moov Money, Wave, cartes — le code est déjà prêt et testé)
7. **Livraison** : partenaires de livraison + suivi livreur enrichi
8. **Versements vendeurs** (mass payout) — quand la marketplace grossira

---

*Fait avec soin pour SAMAK. Une question ? Demande-moi !*
