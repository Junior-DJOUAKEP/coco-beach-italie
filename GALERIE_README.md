# Module Galerie – Coco Italia Beach

## Déjà intégré ✅

- Lien **Galerie** ajouté dans le menu (desktop + mobile)
- Fichiers admin dans `/admin/`
- Page publique `/pages/galerie.php`
- Mot de passe admin dans `config.php` (ou `.env`)

## Accès admin

| URL | Action |
|-----|--------|
| `/admin/login.php` | Se connecter |
| `/admin/dashboard.php` | Tableau de bord |

**Mot de passe par défaut :** `CHANGEZ_MOI_dans_le_fichier_.env`

Pour le changer :
1. Dans `.env` : `ADMIN_PASSWORD=TonNouveauMotDePasse`
2. Ou directement dans `config.php` : `define('ADMIN_PASSWORD', '...');`

## Comment l'utiliser (pour le client)

1. Va sur `/admin/login.php` → entre le mot de passe
2. Crée une édition : **Acte I**, **Acte II**, etc. avec la date
3. Clique « Ajouter photos » → glisse les photos ou sélectionne depuis le téléphone
4. Les photos apparaissent automatiquement sur `/pages/galerie.php`
5. Plus tard, crée Acte II → les photos de l'Acte I restent visibles

## Structure des uploads

```
uploads/galerie/
  acte_01/
    acte_info.json
    photo1.jpg
    photo2.jpg
  acte_02/
    ...
```

Le dossier `uploads/` est protégé (pas d'exécution PHP, pas de listing).
