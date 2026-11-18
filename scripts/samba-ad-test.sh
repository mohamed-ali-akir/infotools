#!/usr/bin/env bash
# Crée un contrôleur de domaine Active Directory de TEST (Samba) sur une machine Debian/Ubuntu
# jetable, avec les groupes et comptes utilisés par tests/Feature/LdapIntegrationTest.php.
# À lancer en root. NE PAS utiliser sur un serveur de production.
set -euo pipefail

apt-get install -y samba samba-ad-dc winbind ldap-utils
systemctl disable --now smbd nmbd winbind 2>/dev/null || true
rm -f /etc/samba/smb.conf

samba-tool domain provision --realm=CORP.LOCAL --domain=CORP --server-role=dc \
    --dns-backend=SAMBA_INTERNAL --adminpass='Admin#2026Pass' --use-rfc2307
samba -D && sleep 5

samba-tool group add Commerciaux
samba-tool group add Responsables
samba-tool group add Developpeurs
samba-tool user create alice.martin 'Alice#2026Pass' --given-name=Alice --surname=Martin --mail-address=alice.martin@corp.local
samba-tool user create claire.leroy 'Claire#2026Pass' --given-name=Claire --surname=Leroy --mail-address=claire.leroy@corp.local
samba-tool user create dev.durand 'Dev#2026Pass' --given-name=Dev --surname=Durand
samba-tool group addmembers Commerciaux alice.martin
samba-tool group addmembers Responsables claire.leroy
samba-tool group addmembers Developpeurs dev.durand
# groupe imbriqué : « Equipe Lyon » est membre de « Commerciaux »
samba-tool group add "Equipe Lyon"
samba-tool user create bruno.petit 'Bruno#2026Pass' --given-name=Bruno --surname=Petit
samba-tool group addmembers "Equipe Lyon" bruno.petit
samba-tool group addmembers Commerciaux "Equipe Lyon"

# Le certificat du DC est émis pour <nom-machine>.corp.local par l'autorité ci-dessous
echo "127.0.0.1 $(hostname).corp.local" >> /etc/hosts
echo "Autorité de certification : /var/lib/samba/private/tls/ca.pem"
echo "Test : LDAP_TEST_HOST=ldaps://$(hostname).corp.local:636 LDAP_TEST_BASE_DN='DC=corp,DC=local' LDAP_TEST_DOMAIN=corp.local \\"
echo "       LDAP_TEST_CA_CERT=/var/lib/samba/private/tls/ca.pem LDAP_TEST_COMMERCIAL='alice.martin:Alice#2026Pass' \\"
echo "       LDAP_TEST_MANAGER='claire.leroy:Claire#2026Pass' LDAP_TEST_OTHER='dev.durand:Dev#2026Pass' \\"
echo "       LDAP_TEST_NESTED='bruno.petit:Bruno#2026Pass' \\"
echo "       php artisan test --filter=LdapIntegrationTest"
