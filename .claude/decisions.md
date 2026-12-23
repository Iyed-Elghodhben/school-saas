# 🎯 DÉCISIONS ARCHITECTURALES - SCHOOL SAAS

## 🏗️ Architecture Générale (13/06/2026)

### Décision: Modular Monolith (pattern Iberis)
**Contexte**: Choisir entre microservices, monolith classique, ou modulaire
**Options considérées**:
1. ✅ **CHOISI**: Modular Monolith avec l5-modular
2. ❌ **ÉCARTÉ**: Microservices (trop complexe pour équipe solo)
3. ❌ **ÉCARTÉ**: Monolith classique (difficile à maintenir en cas de panne)

**Justification**:
- Si un module casse, les autres continuent de fonctionner
- Pattern éprouvé sur Iberis (projet de référence)
- Un seul déploiement, une seule base de code
- Chaque module développable et testable indépendamment

**Impact**: Architecture "broken system" — Finance peut être en dev pendant qu'Enrollment est en prod

---

## 🖥️ Frontend (13/06/2026)

### Décision: Vue 3 SPA Séparée
**Contexte**: Vue intégré dans Laravel (Inertia) vs SPA séparée
**Options considérées**:
1. ✅ **CHOISI**: Vue 3 SPA dans dossier séparé
2. ❌ **ÉCARTÉ**: Inertia.js (plus difficile d'extraire une app mobile plus tard)

**Justification**:
- Même API pourra alimenter une app mobile parent future
- Séparation totale frontend/backend
- Laravel = pure API REST avec JWT

---

## 🔐 Authentification (13/06/2026)

### Décision: JWT (tymon/jwt-auth)
**Contexte**: Sanctum vs Passport vs JWT
**Options considérées**:
1. ✅ **CHOISI**: tymon/jwt-auth
2. ❌ **ÉCARTÉ**: Laravel Sanctum (cookie-based, moins adapté SPA cross-origin)
3. ❌ **ÉCARTÉ**: Laravel Passport (trop lourd pour ce besoin)

**Justification**:
- Même pattern qu'Iberis (pattern familier)
- Stateless — parfait pour SPA + future app mobile
- Token contient school_id pour tenancy automatique

---

## 🗄️ Base de Données (13/06/2026)

### Décision: MySQL Single Database + school_id sur chaque table
**Contexte**: Comment isoler les données de chaque école
**Options considérées**:
1. ✅ **CHOISI**: Single DB avec school_id + Global Scope Eloquent
2. ❌ **ÉCARTÉ**: Base de données séparée par école (complexe à maintenir)
3. ❌ **ÉCARTÉ**: Schémas séparés (MySQL ne supporte pas natif)

**Justification**:
- Simple à développer et maintenir
- Global Scope Eloquent = protection automatique contre leaks
- Possibilité de rapports cross-école pour admin SaaS
- Standard pour SaaS à cette échelle (< 500 écoles)

**Règle**: Chaque table a un index sur `school_id`. Middleware injecte automatiquement.

---

## 🌍 Internationalisation (13/06/2026)

### Décision: 3 langues — Arabe prioritaire
**Contexte**: Marché tunisien multilingue
**Langues**: ar (arabe), fr (français), en (anglais)
**Priorité**: Arabe d'abord, français ensuite

**Justification**:
- Directeurs d'écoles privées tunisiennes: fr/ar quotidien
- Parents: ar principalement
- Interface admin: fr/ar
- Avantage concurrentiel sur outils étrangers

---

## 📱 Communication Parents (13/06/2026)

### Décision: WhatsApp via Twilio + Queue
**Contexte**: Comment notifier les parents efficacement
**Options considérées**:
1. ✅ **CHOISI**: WhatsApp Business API via Twilio + Laravel Queue
2. ❌ **ÉCARTÉ**: Email (parents tunisiens ne vérifient pas les emails)
3. ❌ **ÉCARTÉ**: SMS seul (WhatsApp plus utilisé en Tunisie)

**Justification**:
- Parents tunisiens = WhatsApp natif
- Queue = système ne plante pas si Twilio est down
- Twilio = fallback SMS automatique si WhatsApp échoue

---

## 🛣️ Roadmap MVP (13/06/2026)

### Décision: 3 features seulement en MVP
**Contexte**: Quelles features construire en premier
**Features choisies**:
1. Inscription en ligne (Enrollment)
2. Suivi frais + paiements (Finance)
3. Portail parents — notes + absences

**Features exclues du MVP**:
- Emploi du temps (trop complexe)
- Paie enseignants (hors scope MVP)
- App mobile (après validation produit)
- Intégrations paiements en ligne (Phase 2)

**Justification**: ROI immédiat pour le directeur. Ces 3 features réduisent sa douleur du mardi matin.

---

## 🗺️ Routes l5-modular sans préfixe /api/ (13/06/2026)

### Décision: Garder les routes sans préfixe /api/
**Contexte**: l5-modular charge `Module/routes/api.php` avec middleware `api` mais sans préfixe URL `/api/`
**Options considérées**:
1. ✅ **CHOISI**: Garder tel quel — routes sous `/v1/...`
2. ❌ **ÉCARTÉ**: Ajouter préfixe manuellement dans chaque module (duplication)
3. ❌ **ÉCARTÉ**: Modifier le service provider l5-modular (trop invasif)

**Justification**: Le versioning `/v1/` dans nos routes suffit. Le préfixe `/api/` n'apporte rien de fonctionnel pour une API pure sans routes web concurrentes.

**Impact**: Tous les endpoints commencent par `/v1/` — documenter dans le frontend Vue.

---

## 🚀 Prochaines Décisions à Prendre

- [ ] Structure exacte du token JWT (quels champs inclure ?)
- [ ] Système de rôles: Director / Teacher / Parent / Student
- [ ] Versioning API: /api/v1/ ou pas de versioning pour MVP ?
- [ ] Paiements en ligne: Flouci ou Konnect pour Phase 2 ?
- [ ] Soft deletes sur toutes les tables ou seulement les critiques ?

---

## 📋 Périmètre Officiel — Spec Fonctionnelle (14/06/2026)

### IN SCOPE (Phase 1)
> Réf. Spec §4.1

| Module | Description |
|--------|-------------|
| Gestion élèves | Inscriptions, dossiers, classes, affectations |
| Personnel | Enseignants, administratifs, surveillants, congés |
| Emploi du temps | EDT drag-and-drop, conflits, export PDF/iCal |
| Absences & présences | Appel électronique, alertes, justificatifs |
| Notes & bulletins | Saisie, coefficients, moyennes, bulletins PDF |
| Finance | Frais sco, paiements, impayés, reçus |
| Bibliothèque | Catalogue, emprunts, retours, réservations |
| Portail parents & élèves | Lecture seule, messagerie, notifications |
| Communication | Messagerie interne, annonces, agenda, SMS |
| Dashboards & rapports | KPIs, statistiques, exports PDF/Excel/CSV |
| Ressources matérielles | Salles, équipements, réservations |

### OUT OF SCOPE (Phase 1)
> Réf. Spec §4.2 — Ne pas implémenter

- ❌ Paie du personnel (module RH complet)
- ❌ Comptabilité générale de l'établissement
- ❌ Plateforme e-learning / LMS
- ❌ Application mobile native iOS/Android

### ⚠️ Conflit: Architecture Course/Video vs Spec
L'architecture vidéo/LMS dans `patterns.md` et `decisions.md` a été explorée avant la formalisation du spec.
**Le spec §4.2 confirme que le LMS est hors périmètre Phase 1.**
Le module `Course` reste en Phase 2+ — ne pas l'implémenter avant que la Phase 1 soit complète et validée.

### Rôles (Spec §7.3 vs Implémentation Actuelle)
Spec définit: Super Admin, Directeur, Enseignant, Admin, Parent, Élève
Implémentation actuelle: `director`, `teacher`, `parent`, `student`, `cashier`, `secretary`
→ `cashier` et `secretary` correspondent au rôle `Admin` du spec
→ `Super Admin` = rôle SaaS (multi-école) — à implémenter lors du backoffice SaaS

---

## 🎬 Video Upload & LMS (13/06/2026)

### Décision: Chunked Upload Backend + Local Storage Dev / Bunny.net Prod
**Contexte**: Ajouter une feature vidéo type Udemy — teacher upload, student watch
**Options considérées**:
1. ✅ **CHOISI**: Upload chunked vers backend → filesystem Laravel (dev) → Bunny.net (prod) via driver pattern
2. ❌ **ÉCARTÉ**: Upload direct vers S3/Cloud (nécessite setup AWS en dev, ajoute complexité sans valeur pour MVP)
3. ❌ **ÉCARTÉ**: Cloudflare Stream (plus cher que Bunny.net pour usage à faible volume)
4. ❌ **ÉCARTÉ**: Upload complet non-chunked (bloque complètement si connexion coupée à 95%)

**Justification**:
- Bunny.net = CDN + HLS transcoding automatique + API simple + prix raisonnable (Phase 2)
- Dev local = filesystem Laravel (identique côté logique, swap via `VIDEO_DRIVER=local|bunny` dans .env)
- Chunked = resume si connexion coupée — critique pour des fichiers 1–5GB en Tunisie (réseau instable)
- Pattern TUS-inspired = simple à implémenter sans dépendance externe

**Impact**: Nouveau module `Course` avec 6 tables. Queue worker requis. Range requests pour streaming.

---

### Décision: Nouveau Module `Course` (pas intégré dans `Academic`)
**Contexte**: Où placer la feature vidéo dans l'architecture modulaire existante
**Options considérées**:
1. ✅ **CHOISI**: Module `Course` séparé (`app/Modules/Course/`)
2. ❌ **ÉCARTÉ**: Intégré dans `Academic` (Academic = classes + emploi du temps, scope LMS différent)
3. ❌ **ÉCARTÉ**: Module `Video` seul (la vidéo sans cours n'a pas de sens métier)

**Justification**:
- Cours = concept LMS (Learning Management System) distinct de la gestion académique traditionnelle
- Module séparé = peut être activé/désactivé par école indépendamment des autres modules
- Architecture "broken system" : Finance peut être down, Course continue de fonctionner

---

### Décision: Pas de Transcoding en Dev (Simulation via Driver Pattern)
**Contexte**: Transcoding multi-bitrate (360p/720p/1080p) nécessite ffmpeg ou service externe
**Options considérées**:
1. ✅ **CHOISI**: Dev = sauvegarder le fichier brut + mettre status 'ready' directement via `ProcessVideoJob`
2. ❌ **ÉCARTÉ**: ffmpeg en local (installation complexe sur WAMP Windows, pas de valeur ajoutée pour dev)
3. ❌ **ÉCARTÉ**: Bunny.net dès le dev (coût + configuration externe = friction inutile)

**Justification**:
- Dev = tester le flow complet upload→processing→watch sans transcoding réel
- Prod = `ProcessVideoJob` délègue à `VideoProcessingService` qui appelle Bunny.net API
- Découplage via `VIDEO_DRIVER` dans `.env` — aucune modification de code requise pour passer en prod

---

### Décision: Upload Session UUID (pas auto-increment)
**Contexte**: Identifier les sessions d'upload
**Choix**: UUID v4 pour `video_upload_sessions.id`

**Justification**:
- UUID = non-guessable → impossible de deviner une session d'un autre utilisateur
- Auto-increment = session ID 42 → essayer 41, 43... = vecteur d'attaque évident
- Cohérent avec les best practices sécurité (jamais exposer des IDs séquentiels dans des URLs de ressources sensibles)

---

*Dernière mise à jour: 13/06/2026 — Video Upload Architecture décidée*
