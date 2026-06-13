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

*Dernière mise à jour: 13/06/2026 — Session architecture initiale*
