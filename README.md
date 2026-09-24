# SAÉ 5.REAL.01-Back - Développement avancé

## Accès à la machine virtuelle (CI/CD & Runner)

La machine virtuelle héberge le GitLab Runner pour l'exécution automatique des pipelines CI/CD du projet.

### Informations de connexion

- **Adresse IP :** `10.31.32.109`
- **Utilisateur :** `sae`
- **Port SSH :** `22`
- **Clé privée :** `~/.ssh/id_rsa_sae501`

### Procédure de connexion

```bash
ssh -i ~/.ssh/id_rsa_sae501 sae@10.31.32.109
```

> **Réseau :** L'adresse IP `10.31.32.109` étant privée, la connexion nécessite d'être sur le réseau local de l'IUT ou d'avoir le VPN universitaire actif.
