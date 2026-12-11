---
name: mbo-smoke
description: Smoke test manuel du module MBO (ps_mbo) sur une version PrestaShop, via le back-office. Use when the user asks to smoke test MBO, valider MBO sur une nouvelle version PS, tester la Marketplace du back-office, vérifier que MBO s'affiche, or says "mbo smoke", "smoke test mbo", "je teste MBO sur la 9.2".
---

# Smoke test MBO

Vérifie que ps_mbo fonctionne sur une version PrestaShop donnée, en général une version
pas encore publiée installée depuis un zip local. Le module est déjà embarqué dans le zip,
il n'y a donc rien à installer côté MBO.

Le test est un sanity check visuel : quatre vérifications, puis un verdict.

## Entrées attendues

L'utilisateur fournit deux choses, en général dans sa demande :

- le **chemin du zip** PrestaShop à tester (ex: `~/Downloads/prestashop_classic_9.2.0-6.0.zip`) ;
- la **version réelle** de ce zip (ex: `9.2.0-6.0`).

Si l'une des deux manque, la demander avant toute action. Ne jamais deviner un chemin de zip.

Si l'utilisateur dit que le shop est déjà installé, sauter l'étape 0.

## Étape 0 : installer le shop (si le shop n'existe pas encore)

Cas nominal : l'utilisateur s'est placé dans un dossier vide, prêt à recevoir l'install.
Vérifier d'abord où on est, car l'extraction se fait dans le répertoire courant :

```bash
pwd && ls -A
```

- Si le dossier n'est pas vide, ou si c'est un dépôt git, s'arrêter et demander confirmation.
  Une install écrase le contenu du dossier courant.
- Si l'utilisateur n'est pas encore dans un dossier dédié :
  `mkdir -p ~/www/<nom_shop> && cd ~/www/<nom_shop>`

Nom du shop : proposer le `basename` du dossier courant, et le faire confirmer.
Il sert de nom de projet ddev et de domaine `<nom_shop>.ddev.site`, il doit être unique.

Puis installer :

```bash
ps_tool shop install <nom_shop> <version_pour_php> --from-zip <chemin_du_zip>
```

`<version_pour_php>` n'est pas la version réelle du zip, c'est un label que `ps_tool`
sait mapper vers une version PHP. Règle :

- zip en 9.x : passer `9.0.2` (donne PHP 8.2) ;
- zip en 8.x : passer `8.2.3` (donne PHP 8.1).

Un label comme `9.2.0-6.0` serait rejeté silencieusement par la validation d'argument,
et retomberait sur la version par défaut sans le dire.

Conséquence à retenir pour la suite : le registre enregistrera ce label, pas la version
réelle. **Le rapport final doit citer la version réelle du zip donnée par l'utilisateur,
jamais celle remontée par `ps_tool shop info`.**

Si l'install CLI échoue sur la version PHP : `ddev config --php-version=8.3 && ddev restart`,
puis relancer l'install.

## Étape 1 : récupérer les coordonnées du shop

```bash
ps_tool shop info <nom_shop> --json
```

Donne `url`, `adminUrl`, `adminDir`, `version`, `status`. Le dossier admin est randomisé
au packaging du zip, ne jamais le deviner.

Si `status` vaut `stopped` : `ps_tool shop start <nom_shop>`.
Si `adminUrl` est vide : le dossier admin est introuvable, signaler et arrêter.

Identifiants par défaut de `ps_tool` : `admin@prestashop.com` / `presta123`.
Ils ne sont stockés nulle part, demander à l'utilisateur s'ils ont été personnalisés
à l'install via `--admin-email` / `--admin-password`.

## Étape 2 : état du module côté fichiers

```bash
ps_tool mbo status <nom_shop>
```

Note la version de ps_mbo et l'environnement (prod / preprod). À reporter dans le verdict :
c'est le contexte qui explique la plupart des écarts.

## Étape 3 : parcours back-office (Playwright MCP)

Naviguer vers `adminUrl`. Toujours prendre un screenshot à chaque check, ce sont les
preuves du rapport.

Le navigateur Playwright est une ressource partagée et unique : il doit être fermé à la
fin du parcours, y compris si le test s'arrête en cours de route. Voir l'étape 5.

**Modales d'annonce** : une modale peut s'ouvrir à tout moment, typiquement sur la page
Marketplace, pour annoncer une nouveauté. Ce n'est pas un échec et ce n'est pas bloquant :
la fermer (bouton de fermeture ou `Escape`) et poursuivre le check en cours. Le mentionner
en une ligne dans le rapport, à titre d'information, sans que cela pèse sur le verdict.
Ne jamais cliquer sur son appel à l'action : elle peut emmener ailleurs dans le back-office
et faire perdre le fil du parcours.

### Check 1 : login

Page avec les champs `Adresse e-mail` et `Mot de passe`, bouton `SE CONNECTER`.
Remplir, valider. Attendre le tableau de bord.

### Check 2 : tableau de bord, blocs MBO

Deux zones sont injectées par MBO :

- Colonne de gauche : un bloc bleu, sous l'une de ces deux formes, toutes deux nominales :
  - `CONNECTEZ-VOUS POUR RECEVOIR LES NOTIFICATIONS DU MODULE ICI`, avec un bouton `Se connecter` ;
  - `VÉRIFIEZ VOTRE BOUTIQUE`, avec un bouton `Configurer la boutique` (shop non vérifié,
    typiquement en local ddev). Ce bloc peut aussi apparaître dans les résultats de la Marketplace.
- Colonne de droite : bloc `Actualités PrestaShop` (flux RSS, avec des articles datés)
  et bloc `Apprendre et développer votre business`.

**Signal d'échec** : le texte `Oh non... Quelque chose s'est mal passé` remplace l'un de ces
blocs, ou les deux. C'est le symptôme d'un script CDC introuvable.
Dans ce cas, relever les erreurs de la console navigateur et les requêtes réseau en échec
(le fichier `mbo-cdc.umd.js`), et les inclure dans le rapport : c'est l'information utile,
pas la capture seule.

### Check 3 : entrée de menu et page Marketplace

Menu de gauche, section `PERSONNALISER` > `Modules`. Doit contenir deux entrées :
`Marketplace` et `Gestionnaire de modules`.

**Signal d'échec** : `Marketplace` absent du menu. MBO n'est pas chargé du tout.

Cliquer sur `Marketplace`. La page nominale affiche le bandeau noir
`TROUVER DES MODULES POUR DÉVELOPPER VOTRE ACTIVITÉ`, une barre de recherche, des
catégories (`Gestion de boutique`, `Paiement`, etc.), puis les sections
`Que souhaitez-vous faire ?` et `MODULES SPONSORISÉS`.

**Signal d'échec** : page vide avec `Oh non... Quelque chose s'est mal passé` et un bouton
`Rafraîchir la page`.

### Check 4 : installation d'un module gratuit

Chercher `Stripe` dans la barre de recherche de la Marketplace.

Résultat attendu : `1 modules compatibles avec votre boutique`, avec la carte
`Stripe Official (prêt pour la SCA)`, badges `Compatible` et `Verified+`,
mention `Installation gratuite`, bouton `Installer`.

Cliquer sur `Installer`. Le bouton passe par un état `Analyse de la boutique`.

**Succès** : toast vert `Le module <nom> a bien été installé`, la carte affiche le badge
`Installé` et les boutons `Configurer` et `Actions`.

**Échec** : toast d'erreur, et la carte revient à son état initial avec le bouton `Installer`.
Relever le texte exact du toast.

**Cas non concluant, à ne PAS traiter comme un échec** : la recherche renvoie
`0 modules compatibles avec votre boutique`, ou aucun module gratuit n'apparaît.
Sur une version PS récente, c'est attendu : les modules ne sont pas encore déclarés
compatibles. Le back-office n'affiche que les modules compatibles, c'est le comportement
voulu : ne pas chercher à lister les modules incompatibles, ils sont filtrés par design.
Le verdict doit alors être `NON CONCLUANT` sur ce seul check, en disant explicitement
qu'une validation manuelle d'un module est nécessaire pour trancher.

## Étape 4 : verdict

Rapport court, dans cet ordre :

1. Contexte : version réelle du zip testé (pas celle du registre), version ps_mbo,
   environnement MBO, nom du shop.
2. Un statut par check : `OK`, `KO`, ou `NON CONCLUANT`, une ligne chacun.
3. Pour chaque `KO` : le symptôme observé, plus les erreurs console ou réseau associées.
4. Verdict global, et s'il y a lieu la phrase explicite qu'un module doit être validé
   manuellement car aucun n'est déclaré compatible avec cette version.

Ne pas conclure `OK` global si un seul check est `NON CONCLUANT` : le dire tel quel.

## Étape 5 : fermer le navigateur

Toujours terminer par la fermeture de la session Playwright :

```
browser_close
```

C'est obligatoire dans tous les cas de sortie, pas seulement en cas de succès :

- test terminé normalement ;
- check en échec qui interrompt le parcours ;
- abandon parce que le shop est injoignable ou que le login échoue.

Le serveur Playwright MCP ne gère qu'un seul navigateur. Une session laissée ouverte
garde la fenêtre à l'écran et fait démarrer le run suivant sur une page déjà authentifiée,
ce qui fausse le check 1 et peut masquer une régression du login.

Ordre à respecter : prendre tous les screenshots et relever les erreurs console ou réseau
**avant** de fermer. Une fois le navigateur fermé, ces informations ne sont plus
récupérables et il faut rejouer tout le parcours.

Rédiger le verdict après la fermeture : il n'a pas besoin du navigateur.
