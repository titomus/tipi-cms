# Redirections SEO natives (proposition)

Depuis Administration > Redirections SEO, saisir une paire de chemins locaux par ligne (source destination), puis confirmer avec le mot de passe propriétaire. Le formulaire remplace uniquement le bloc délimité par BEGIN/END TIPI SEO REDIRECTS dans le .htaccess, avant le front controller. Une liste vide le retire. Les destinations doivent être publiées, les sources ne peuvent pas être des pages publiées ni des routes système. Les chemins exacts sont normalisés ; pas de regex personnalisée, URL externe ni redirection de POST. Les query strings existantes restent gérées par Apache. Les règles manuelles antérieures restent intactes et peuvent primer sur le bloc Tipi : vérifier la réponse réelle.

## MCP

- cms_list_redirects : liste des règles gérées et SHA-256 du .htaccess, sans exposer son contenu complet.
- cms_prepare_redirects : reçoit la liste complète (source, target), l'empreinte actuelle et prépare une proposition privée. Nécessite les droits éditoriaux d'écriture/publication ; en OAuth, app:read et app:write. Aucune modification Apache depuis MCP. Le propriétaire valide la proposition dans /admin?redirects=1 avec CSRF et mot de passe. Une proposition obsolète n'est pas préremplie.

## Exploitation et rollback

Avant chaque modification, une copie complète du .htaccess est conservée dans redirect-history dans le stockage privé. L'écriture atomique conserve les permissions Unix du fichier existant et vérifie l'empreinte avant remplacement. Les fichiers symboliques et configurations sans ancre Tipi connue sont refusés. Pour un rollback courant, ressaisir la liste précédente via le gestionnaire. Pour une restauration d'urgence, le propriétaire peut restaurer la copie privée via son accès hébergeur. Ne pas exposer les sauvegardes sur le Web.

Vérifier sur Apache/LiteSpeed, par exemple curl -I https://exemple.fr/ancien, puis curl -IL https://exemple.fr/ancien : 301, Location attendue, destination 200. PHP built-in server n'interprète pas .htaccess ; le test smoke vérifie uniquement la mutation du fichier, les autorisations et la sauvegarde. Tester aussi le sitemap, /admin, /api et /mcp. Le module ne modifie pas les slugs et ne crée pas de redirections automatiques à la suppression de pages.
